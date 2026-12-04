
<x-app-layout>

    <x-slot name="header">
        <div class="dashboard-header">
            <span>MA MARKETPLACE</span>
            <h2>Mon espace personnel</h2>
        </div>
    </x-slot>

    <style>
        .dashboard-page {
            background: #111111;
            min-height: 100vh;
            padding: 45px 22px 70px;
            color: #ffffff;
        }

        .dashboard-container {
            max-width: 1250px;
            margin: auto;
        }

        .dashboard-header span {
            color: #b18b4b;
            font-size: 10px;
            letter-spacing: 3px;
            font-weight: 700;
        }

        .dashboard-header h2 {
            color: #ffffff;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 25px;
            margin-top: 5px;
        }

        .welcome-card {
            background: #171717;
            color: white;
            border-radius: 5px;
            padding: 55px 50px;
            margin-bottom: 35px;
            position: relative;
            overflow: hidden;
        }

        .welcome-card::after {
            content: "MA";
            position: absolute;
            right: 35px;
            bottom: -65px;
            font-family: Georgia, serif;
            font-size: 230px;
            color: rgba(255,255,255,.035);
            pointer-events: none;
        }

        .welcome-label {
            color: #c5a36b;
            font-size: 10px;
            letter-spacing: 3px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .welcome-card h1 {
            color: white;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 38px;
            font-weight: 400;
            margin-bottom: 12px;
        }

        .welcome-card p {
            color: #c8c8c8;
            font-size: 14px;
            margin: 0;
        }

        .dashboard-section {
            background: #202020;
            border: 1px solid #333333;
            padding: 30px;
            margin-bottom: 25px;
            border-radius: 5px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }

        .section-icon {
            width: 43px;
            height: 43px;
            background: #332a1b;
            color: #bd984e;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            border-radius: 3px;
            flex-shrink: 0;
        }

        .dashboard-section h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 22px;
            font-weight: 500;
            color: #ffffff;
            margin: 0;
        }

        .section-description {
            color: #afafaf;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .dashboard-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .dashboard-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 20px;
            background: #bd984e;
            border: 1px solid #bd984e;
            color: #111111 !important;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            transition: .25s ease;
            cursor: pointer;
            border-radius: 2px;
        }

        .dashboard-button:hover {
            background: #d6b36a;
            border-color: #d6b36a;
            color: #111111 !important;
            transform: translateY(-2px);
        }

        .button-gold {
            background: #bd984e;
            border-color: #bd984e;
        }

        .button-outline {
            background: #202020;
            color: #ffffff !important;
            border-color: #444444;
        }

        .button-outline:hover {
            background: #bd984e;
            color: #111111 !important;
            border-color: #bd984e;
        }

        .admin-section {
            background: #1c1c1c;
            border-color: #333333;
        }

        .admin-section h3 {
            color: white;
        }

        .admin-section .section-description {
            color: #afafaf;
        }

        .admin-section .section-icon {
            background: #332a1b;
            color: #d6b36a;
        }

        .notification-item {
            padding: 18px;
            border-bottom: 1px solid #333333;
            background: #202020;
            margin-bottom: 8px;
        }

        .notification-item.unread {
            background: #292116;
            border-left: 3px solid #bd984e;
        }

        .notification-item strong {
            color: #ffffff;
            font-size: 14px;
        }

        .notification-item p {
            color: #afafaf;
            font-size: 13px;
            margin: 7px 0;
        }

        .notification-date {
            color: #888888;
            font-size: 11px;
        }

        .notification-link {
            display: inline-block;
            margin-top: 10px;
            color: #bd984e;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .notification-link:hover {
            text-decoration: underline;
        }

        .notification-count {
            background: #bd984e;
            color: white;
            border-radius: 30px;
            padding: 3px 9px;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .read-label {
            color: #398052;
            font-size: 11px;
            font-weight: 700;
        }

        .empty-message {
            color: #afafaf;
            font-size: 13px;
            padding: 15px 0;
        }

        @media(max-width: 650px) {
            .dashboard-page {
                padding: 25px 14px 45px;
            }

            .welcome-card {
                padding: 35px 25px;
            }

            .welcome-card h1 {
                font-size: 29px;
            }

            .welcome-card::after {
                font-size: 130px;
                right: 10px;
                bottom: -35px;
            }

            .dashboard-section {
                padding: 22px 18px;
            }

            .dashboard-buttons {
                flex-direction: column;
            }

            .dashboard-button {
                width: 100%;
                text-align: center;
            }

            .dashboard-section h3 {
                font-size: 19px;
            }
        }
    </style>

    <div class="dashboard-page">
        <div class="dashboard-container">

            <!-- BIENVENUE -->
            <div class="welcome-card">
                <div class="welcome-label">Votre espace MA MARKETPLACE</div>

                <h1>Bonjour {{ auth()->user()->name }}.</h1>

                <p>
                    Bienvenue dans votre espace personnel.
                    Retrouvez ici tous vos outils et vos activités.
                </p>
            </div>

            <!-- NOTIFICATIONS -->
            <div class="dashboard-section" id="notifications">

                @php
                    $notifications = auth()->user()
                        ->notifications()
                        ->latest()
                        ->take(10)
                        ->get();

                    $unreadCount = auth()->user()
                        ->unreadNotifications()
                        ->count();
                @endphp

                <div class="section-heading">
                    <div class="section-icon">♧</div>

                    <h3>
                        Notifications

                        @if($unreadCount > 0)
                            <span class="notification-count">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </h3>
                </div>

                <p class="section-description">
                    Les dernières informations concernant votre compte et vos commandes.
                </p>

                @if($notifications->contains(fn($notification) => is_null($notification->read_at)))
                    <form method="POST" action="{{ route('notifications.toutLire') }}" style="margin-bottom:20px;">
                        @csrf

                        <button type="submit" class="dashboard-button button-outline">
                            Tout marquer comme lu
                        </button>
                    </form>
                @endif

                @forelse($notifications as $notification)

                    <div class="notification-item {{ is_null($notification->read_at) ? 'unread' : '' }}">

                        <strong>
                            {{ $notification->data['titre'] ?? 'Notification' }}
                        </strong>

                        <p>
                            {{ $notification->data['message'] ?? '' }}
                        </p>

                        <span class="notification-date">
                            {{ $notification->created_at->format('d/m/Y à H:i') }}
                        </span>

                        <div>
                            @if(is_null($notification->read_at))

                                <form method="POST"
                                      action="{{ route('notifications.lire', $notification->id) }}"
                                      style="margin-top:12px;">
                                    @csrf

                                    <button type="submit" class="dashboard-button button-outline">
                                        Marquer comme lu
                                    </button>
                                </form>

                            @else
                                <span class="read-label">✓ Lu</span>
                            @endif
                        </div>

                        @if(isset($notification->data['commande_id']))
                            <a class="notification-link"
                               href="{{ route('commandes.show', $notification->data['commande_id']) }}">
                                Voir ma commande →
                            </a>
                        @endif

                    </div>

                @empty
                    <p class="empty-message">
                        Vous n'avez pas encore de notification.
                    </p>
                @endforelse

            </div>

            <!-- ESPACE CLIENT -->
            <div class="dashboard-section">

                <div class="section-heading">
                    <div class="section-icon">◇</div>
                    <h3>Espace client</h3>
                </div>

                <p class="section-description">
                    Découvrez les produits, effectuez vos achats et retrouvez vos commandes.
                </p>

                <div class="dashboard-buttons">

                    <a href="{{ route('accueil') }}" class="dashboard-button button-gold">
                        Découvrir les produits →
                    </a>

                    <a href="{{ route('panier.index') }}" class="dashboard-button button-outline">
                        Mon panier
                    </a>

                    <a href="{{ route('commandes.index') }}" class="dashboard-button button-outline">
                        Mes commandes
                    </a>

                </div>
            </div>

            <!-- ESPACE COMMERCANT -->
            @if(in_array(auth()->user()->role, ['commercant', 'admin']))

                <div class="dashboard-section">

                    <div class="section-heading">
                        <div class="section-icon">⌂</div>
                        <h3>Espace commerçant</h3>
                    </div>

                    <p class="section-description">
                        Gérez vos produits et développez votre boutique.
                    </p>

                    <div class="dashboard-buttons">

                        <a href="{{ route('commercant.produits.index') }}" class="dashboard-button button-outline">
                            Mes produits
                        </a>

                        <a href="{{ route('commercant.produits.create') }}" class="dashboard-button button-gold">
                            + Ajouter un produit
                        </a>

                        <a href="{{ route('commercant.commandes.index') }}" class="dashboard-button button-outline">
                            Mes ventes et commandes
                        </a>

                    </div>
                </div>

            @endif

            <!-- ADMINISTRATION -->
            @if(auth()->user()->role === 'admin')

                <div class="dashboard-section admin-section">

                    <div class="section-heading">
                        <div class="section-icon">⚙</div>
                        <h3>Administration</h3>
                    </div>

                    <p class="section-description">
                        Pilotez MA MARKETPLACE : commerçants, commandes,
                        catégories et avis clients.
                    </p>

                    <div class="dashboard-buttons">

                        <a href="{{ route('admin.demandes') }}" class="dashboard-button button-gold">
                            Demandes commerçants
                        </a>

                        <a href="{{ route('admin.commandes.index') }}" class="dashboard-button button-outline">
                            Gestion des commandes
                        </a>

                        <a href="{{ route('admin.categories.index') }}" class="dashboard-button button-outline">
                            Gestion des catégories
                        </a>

                        <a href="{{ route('admin.avis.index') }}" class="dashboard-button button-outline">
                            Gestion des avis
                        </a>

                    </div>
                </div>

            @endif

        </div>
    </div>

</x-app-layout>
