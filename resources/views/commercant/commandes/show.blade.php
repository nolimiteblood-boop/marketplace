
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#44352b]">
            📦 Détail de ma vente
        </h2>
    </x-slot>

    <div style="background:#faf8f5; min-height:80vh; padding:35px 20px;">
        <div style="max-width:1000px; margin:auto;">

            <!-- INFORMATIONS COMMANDE -->

            <div style="background:white; padding:28px; border-radius:13px; margin-bottom:22px;">

                <h1 style="font-size:25px; font-weight:bold; color:#44352b;">
                    Commande {{ $commande->numero }}
                </h1>

                <p style="color:#777; margin-top:8px;">
                    Passée le {{ $commande->created_at?->format('d/m/Y à H:i') }}
                </p>

                <p style="margin-top:15px; color:#76533b;">
                    <strong>Statut :</strong>
                    {{ str_replace('_', ' ', ucfirst($commande->statut)) }}
                </p>

                <p style="color:#76533b; margin-top:5px;">
                    <strong>Paiement :</strong>
                    {{ str_replace('_', ' ', ucfirst($commande->statut_paiement)) }}
                </p>

                @if($commande->statut_paiement === 'paye')
                    <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
                        @if(in_array($commande->statut, ['en_attente', 'confirmee'], true))
                            <form method="POST" action="{{ route('commercant.commandes.updateStatut', $commande) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="statut" value="en_preparation">
                                <button type="submit" style="padding:12px 16px;background:#bd984e;color:#111;border:0;font-weight:bold;cursor:pointer;">
                                    Démarrer la préparation
                                </button>
                            </form>
                        @elseif($commande->statut === 'en_preparation')
                            <form method="POST" action="{{ route('commercant.commandes.updateStatut', $commande) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="statut" value="expediee">
                                <button type="submit" style="padding:12px 16px;background:#bd984e;color:#111;border:0;font-weight:bold;cursor:pointer;">
                                    Marquer comme expédiée
                                </button>
                            </form>
                        @endif
                    </div>
                    @if(session('success'))
                        <p style="margin-top:14px;color:#398052;">{{ session('success') }}</p>
                    @endif
                @endif

            </div>

            <!-- CLIENT -->

            <div style="background:white; padding:25px; border-radius:13px; margin-bottom:22px;">

                <h2 style="font-size:19px; font-weight:bold; color:#44352b; margin-bottom:15px;">
                    👤 Informations du client
                </h2>

                <p style="color:#555;">
                    <strong>Nom :</strong>
                    {{ $commande->utilisateur?->name ?? 'Client inconnu' }}
                </p>

                <p style="color:#555; margin-top:8px;">
                    <strong>Email :</strong>
                    {{ $commande->utilisateur?->email ?? 'Non disponible' }}
                </p>

            </div>

            <!-- LIVRAISON -->

            <div style="background:white; padding:25px; border-radius:13px; margin-bottom:22px;">

                <h2 style="font-size:19px; font-weight:bold; color:#44352b; margin-bottom:15px;">
                    🚚 Adresse de livraison
                </h2>

                @if ($commande->adresseLivraison)

                    <p style="color:#555;">
                        {{ $commande->adresseLivraison->nom_complet }}
                    </p>

                    <p style="color:#555; margin-top:7px;">
                        {{ $commande->adresseLivraison->adresse }}
                    </p>

                    <p style="color:#555;">
                        {{ $commande->adresseLivraison->code_postal }}
                        {{ $commande->adresseLivraison->ville }}
                    </p>

                    <p style="color:#555;">
                        {{ $commande->adresseLivraison->pays }}
                    </p>

                    <p style="color:#555; margin-top:8px;">
                        <strong>Téléphone :</strong>
                        {{ $commande->adresseLivraison->telephone }}
                    </p>

                @else

                    <p style="color:#777;">
                        Aucune adresse de livraison disponible.
                    </p>

                @endif

            </div>

            <!-- PRODUITS DU COMMERÇANT -->

            <div style="background:white; padding:25px; border-radius:13px; margin-bottom:22px;">

                <h2 style="font-size:19px; font-weight:bold; color:#44352b; margin-bottom:18px;">
                    🛍️ Tes produits dans cette commande
                </h2>

                @forelse ($commande->lignes as $ligne)

                    <div style="display:flex; justify-content:space-between; align-items:center; gap:15px; padding:15px 0; border-bottom:1px solid #eee;">

                        <div>
                            <p style="font-weight:bold; color:#44352b;">
                                {{ $ligne->produit?->nom ?? 'Produit supprimé' }}
                            </p>

                            <p style="font-size:14px; color:#777; margin-top:5px;">
                                Quantité : {{ $ligne->quantite }}
                            </p>

                            <p style="font-size:14px; color:#777;">
                                Prix unitaire :
                                {{ number_format((float)$ligne->prix_unitaire, 2, ',', ' ') }} €
                            </p>
                        </div>

                        <p style="font-weight:bold; color:#76533b; white-space:nowrap;">
                            {{ number_format((float)$ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                        </p>

                    </div>

                @empty

                    <p style="color:#777;">
                        Aucun produit de ta boutique dans cette commande.
                    </p>

                @endforelse

                <div style="display:flex; justify-content:space-between; gap:10px; margin-top:22px; font-size:19px; font-weight:bold; color:#44352b;">

                    <span>Total de tes produits</span>

                    <span style="color:#76533b;">
                        {{ number_format($commande->lignes->sum(fn($ligne) => (float)$ligne->prix_unitaire * $ligne->quantite), 2, ',', ' ') }} €
                    </span>

                </div>

            </div>

            <!-- RETOUR -->

            <a href="{{ route('commercant.commandes.index') }}"
               style="display:inline-block; background:#76533b; color:white; padding:12px 20px; border-radius:8px; font-weight:bold; text-decoration:none;">
                ← Retour à mes commandes
            </a>

        </div>
    </div>

</x-app-layout>
