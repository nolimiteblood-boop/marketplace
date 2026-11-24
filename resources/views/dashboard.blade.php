
<x-app-layout>

    <x-slot name="header">
        <div class="dashboard-header">
            <div>
                <p class="dashboard-surtitle">MA MARKETPLACE</p>
                <h2>Mon tableau de bord</h2>
            </div>
        </div>
    </x-slot>

    <style>
        .dashboard-page {
            background: #faf8f5;
            min-height: 80vh;
            padding: 35px 20px 60px;
        }

        .dashboard-container {
            max-width: 1150px;
            margin: auto;
        }

        .welcome-card {
            background: linear-gradient(120deg, #f3eadf, #e8d5bd);
            padding: 38px;
            border-radius: 15px;
            margin-bottom: 28px;
        }

        .welcome-card h1 {
            font-size: 30px;
            font-weight: bold;
            color: #29251f;
            margin-bottom: 10px;
        }

        .welcome-card p {
            color: #625442;
            font-size: 15px;
        }

        .dashboard-section {
            background: white;
            padding: 28px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 4px 18px #00000008;
        }

        .section-heading {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .section-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3eadf;
            border-radius: 10px;
            font-size: 21px;
        }

        .dashboard-section h3 {
            font-size: 20px;
            font-weight: bold;
            color: #29251f;
        }

        .section-description {
            color: #888;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .dashboard-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .dashboard-button {
            display: inline-block;
            padding: 13px 19px;
            border-radius: 7px;
            color: white;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s;
        }

        .dashboard-button:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }

        .button-brown {
            background: #9b713f;
        }

        .button-dark {
            background: #29251f;
        }

        .button-green {
            background: #398052;
        }

        .button-blue {
            background: #3866a5;
        }

        .dashboard-header h2 {
            color: #29251f;
            font-size: 21px;
        }

        .dashboard-surtitle {
            color: #9b713f;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 4px;
        }

        @media (max-width: 600px) {
            .welcome-card {
                padding: 25px;
            }

            .welcome-card h1 {
                font-size: 24px;
            }

            .dashboard-section {
                padding: 20px;
            }

            .dashboard-buttons {
                flex-direction: column;
            }

            .dashboard-button {
                text-align: center;
            }
        }
    </style>

    <div class="dashboard-page">

        <div class="dashboard-container">

            <!-- BIENVENUE -->
            <div class="welcome-card">
                <h1>
                    Bonjour {{ auth()->user()->name }} !
                </h1>

                <p>
                    Bienvenue dans ton espace personnel.
                    Que souhaites-tu faire aujourd'hui ?
                </p>
            </div>

<!-- NOTIFICATIONS -->
<div class="dashboard-section" id="notifications">
    <div class="section-heading">
        <div class="section-icon">🔔</div>
        <h3>
            Mes notifications
            @if(auth()->user()->unreadNotifications()->count() > 0)
                <span style="background:#c0392b;color:white;padding:3px 9px;border-radius:20px;font-size:13px;">
                    {{ auth()->user()->unreadNotifications()->count() }}
                </span>
            @endif
        </h3>
    </div>

    <p class="section-description">
        Retrouve les dernières informations concernant ton compte et tes commandes.
    </p>

    @php
        $notifications = auth()->user()->notifications()->latest()->take(10)->get();
    @endphp

    @if($notifications->contains(fn($notification) => is_null($notification->read_at)))
        <form method="POST" action="{{ route('notifications.toutLire') }}" style="margin-bottom:15px;">
            @csrf
            <button type="submit" class="dashboard-button button-blue">
                Tout marquer comme lu
            </button>
        </form>
    @endif

    @forelse($notifications as $notification)
        <div style="padding:15px;border-bottom:1px solid #eee;background:{{ $notification->read_at ? '#fff' : '#f5f0e8' }};">

            <strong>
                {{ $notification->data['titre'] ?? 'Notification' }}
            </strong>

            <p style="color:#777;margin-top:5px;">
                {{ $notification->data['message'] ?? '' }}
            </p>

            <small style="color:#999;">
                {{ $notification->created_at->format('d/m/Y à H:i') }}
            </small>

            @if(is_null($notification->read_at))
                <form method="POST" action="{{ route('notifications.lire', $notification->id) }}" style="margin-top:10px;">
                    @csrf
                    <button type="submit" class="dashboard-button button-blue">
                        Marquer comme lu
                    </button>
                </form>
            @else
                <small style="color:green;">✓ Lu</small>
            @endif

            @if(isset($notification->data['commande_id']))
                <div style="margin-top:10px;">
                    <a href="{{ route('commandes.show', $notification->data['commande_id']) }}">
                        Voir ma commande
                    </a>
                </div>
            @endif

        </div>
    @empty
        <p style="color:#888;">Tu n'as pas encore de notification.</p>
    @endforelse
</div>


    <p class="section-description">
        Retrouve les dernières informations concernant ton compte et tes commandes.
    </p>

    @forelse(auth()->user()->notifications()->latest()->take(5)->get() as $notification)

        <div style="padding: 15px; border-bottom: 1px solid #eee;">

            <strong>
                {{ $notification->data['titre'] ?? 'Notification' }}
            </strong>

            <p style="color: #777; margin-top: 5px;">
                {{ $notification->data['message'] ?? '' }}
            </p>

            <small style="color: #999;">
                {{ $notification->created_at->format('d/m/Y à H:i') }}
            </small>

        </div>

    @empty

        <p style="color: #888;">
            Tu n'as pas encore de notification.
        </p>

    @endforelse

</div>


            <!-- ESPACE CLIENT -->
            <div class="dashboard-section">

                <div class="section-heading">
                    <div class="section-icon">🛍️</div>
                    <h3>Espace client</h3>
                </div>

                <p class="section-description">
                    Découvre les produits, effectue tes achats
                    et retrouve tes commandes.
                </p>

                <div class="dashboard-buttons">

                    <a href="{{ route('accueil') }}"
                       class="dashboard-button button-brown">
                        Découvrir les produits
                    </a>

                    <a href="{{ route('panier.index') }}"
                       class="dashboard-button button-dark">
                        🛒 Mon panier
                    </a>

                    <a href="{{ route('commandes.index') }}"
                       class="dashboard-button button-blue">
                        📦 Mes commandes
                    </a>

                </div>
            </div>

            <!-- ESPACE COMMERCANT -->
            @if(in_array(auth()->user()->role, ['commercant', 'admin']))

                <div class="dashboard-section">

                    <div class="section-heading">
                        <div class="section-icon">🏪</div>
                        <h3>Espace commerçant</h3>
                    </div>

                    <p class="section-description">
                        Gère tes produits et développe ta boutique.
                    </p>

                    <div class="dashboard-buttons">

                        <a href="{{ route('commercant.produits.index') }}"
                           class="dashboard-button button-blue">
                            Mes produits
                        </a>

                        <a href="{{ route('commercant.produits.create') }}"
                           class="dashboard-button button-green">
                            + Ajouter un produit
                        </a>

                        <a href="{{ route('commercant.commandes.index') }}"
                           class="dashboard-button button-dark">
                            📦 Mes ventes et commandes
                        </a>

                    </div>
                </div>

            @endif

            <!-- ADMINISTRATION -->
            @if(auth()->user()->role === 'admin')

                <div class="dashboard-section">

                    <div class="section-heading">
                        <div class="section-icon">⚙️</div>
                        <h3>Administration</h3>
                    </div>

                    <p class="section-description">
                        Gère les demandes des commerçants,
                        les commandes, les catégories et les avis clients.
                    </p>

                    <div class="dashboard-buttons">

                        <a href="{{ route('admin.demandes') }}"
                           class="dashboard-button button-dark">
                            Gérer les demandes commerçants
                        </a>

                        <a href="{{ route('admin.commandes.index') }}"
                           class="dashboard-button button-green">
                            📦 Gestion des commandes
                        </a>

                        <a href="{{ route('admin.categories.index') }}"
                           class="dashboard-button button-brown">
                            🗂️ Gestion des catégories
                        </a>

                        <a href="{{ route('admin.avis.index') }}"
                           class="dashboard-button button-blue">
                            ⭐ Gestion des avis
                        </a>

                    </div>
                </div>

            @endif

        </div>
    </div>

</x-app-layout>
