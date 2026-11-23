
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#44352b]">
            📦 Mes commandes clients
        </h2>
    </x-slot>

    <div style="background:#faf8f5; min-height:80vh; padding:35px 20px;">
        <div style="max-width:1150px; margin:auto;">

            <div style="background:white; padding:28px; border-radius:13px; margin-bottom:25px;">
                <h1 style="font-size:26px; font-weight:bold; color:#44352b;">
                    Gestion de mes ventes
                </h1>

                <p style="color:#777; margin-top:8px;">
                    Retrouve ici les commandes contenant les produits de ta boutique.
                </p>

                <p style="margin-top:15px; color:#76533b; font-weight:bold;">
                    Nombre de commandes :
                    {{ $commandes->count() }}
                </p>
            </div>

            @if ($commandes->isEmpty())

                <div style="background:white; padding:45px; border-radius:13px; text-align:center;">
                    <div style="font-size:45px;">📦</div>

                    <h3 style="font-size:21px; font-weight:bold; color:#44352b; margin-top:12px;">
                        Aucune commande pour le moment
                    </h3>

                    <p style="color:#777; margin-top:8px;">
                        Les commandes contenant tes produits apparaîtront ici.
                    </p>
                </div>

            @else

                <div style="display:flex; flex-direction:column; gap:18px;">

                    @foreach ($commandes as $commande)

                        <div style="background:white; padding:25px; border-radius:13px; box-shadow:0 4px 18px #00000008;">

                            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:15px;">

                                <div>
                                    <h3 style="font-size:19px; font-weight:bold; color:#44352b;">
                                        Commande {{ $commande->numero }}
                                    </h3>

                                    <p style="color:#777; margin-top:5px;">
                                        Client :
                                        {{ $commande->utilisateur?->name ?? 'Client inconnu' }}
                                    </p>

                                    <p style="color:#777;">
                                        Date :
                                        {{ $commande->created_at?->format('d/m/Y à H:i') }}
                                    </p>
                                </div>

                                <div>
                                    <span style="background:#f3eadf; color:#76533b; padding:8px 13px; border-radius:20px; font-size:13px; font-weight:bold;">
                                        {{ str_replace('_', ' ', ucfirst($commande->statut)) }}
                                    </span>
                                </div>

                            </div>

                            <div style="border-top:1px solid #eee; margin-top:20px; padding-top:15px;">

                                <h4 style="font-weight:bold; color:#44352b; margin-bottom:10px;">
                                    Tes produits dans cette commande
                                </h4>

                                @foreach ($commande->lignes as $ligne)

                                    <div style="display:flex; justify-content:space-between; gap:15px; padding:9px 0; border-bottom:1px solid #f1eee9;">

                                        <div>
                                            <p style="font-weight:600; color:#44352b;">
                                                {{ $ligne->produit?->nom ?? 'Produit supprimé' }}
                                            </p>

                                            <p style="font-size:13px; color:#777;">
                                                Quantité : {{ $ligne->quantite }}
                                            </p>
                                        </div>

                                        <p style="font-weight:bold; color:#76533b; white-space:nowrap;">
                                            {{ number_format((float)$ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                                        </p>

                                    </div>

                                @endforeach

                                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:18px;">

                                    <p style="font-weight:bold; color:#44352b;">
                                        Total de tes produits :
                                    </p>

                                    <p style="font-size:19px; font-weight:bold; color:#76533b;">
                                        {{ number_format($commande->lignes->sum(fn($ligne) => (float)$ligne->prix_unitaire * $ligne->quantite), 2, ',', ' ') }} €
                                    </p>

                                </div>

                            </div>

                            <div style="margin-top:20px;">

                                <a href="{{ route('commercant.commandes.show', $commande) }}"
                                   style="display:inline-block; background:#76533b; color:white; padding:11px 18px; border-radius:8px; font-weight:bold; text-decoration:none;">
                                    Voir les détails
                                </a>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

            <div style="margin-top:25px;">
                <a href="{{ route('dashboard') }}"
                   style="color:#76533b; font-weight:bold; text-decoration:none;">
                    ← Retour au tableau de bord
                </a>
            </div>

        </div>
    </div>

</x-app-layout>
