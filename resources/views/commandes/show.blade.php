
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color: #76533b;">
            💳 Paiement de ma commande
        </h2>
    </x-slot>

    <div class="py-12" style="background: #f5f0e8; min-height: 80vh;">

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white rounded-2xl shadow-sm p-6 sm:p-8">

                <h1 class="text-2xl font-bold mb-6" style="color: #76533b;">
                    Récapitulatif de ta commande
                </h1>

                <div class="rounded-xl p-4 mb-6" style="background: #f8f3ed;">

                    <p class="text-sm text-gray-500">
                        Numéro de commande
                    </p>

                    <p class="font-bold mb-4" style="color: #44352b;">
                        {{ $commande->numero }}
                    </p>

                    <p class="text-sm text-gray-500">
                        Date de commande
                    </p>

                    <p class="font-semibold" style="color: #44352b;">
                        {{ $commande->created_at->format('d/m/Y à H:i') }}
                    </p>

                </div>

                <h2 class="text-lg font-bold mb-4" style="color: #76533b;">
                    🛍️ Produits commandés
                </h2>

                <div class="space-y-3">

                    @foreach($commande->lignes as $ligne)

                        <div class="flex justify-between items-center border-b pb-3">

                            <div>
                                <p class="font-semibold" style="color: #44352b;">
                                    {{ $ligne->produit->nom ?? 'Produit indisponible' }}
                                </p>

                                <p class="text-sm text-gray-500">
                                    Quantité : {{ $ligne->quantite }}
                                </p>
                            </div>

                            <p class="font-bold" style="color: #76533b;">
                                {{ number_format((float) $ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                            </p>

                        </div>

                    @endforeach

                </div>

                <div class="flex justify-between mt-6 pt-4 border-t">
                    <span class="text-lg font-bold" style="color: #44352b;">
                        Total à payer
                    </span>

                    <span class="text-xl font-bold" style="color: #76533b;">
                        {{ number_format((float) $commande->total, 2, ',', ' ') }} €
                    </span>
                </div>

                <div class="rounded-xl p-5 mt-6" style="background: #f8f3ed;">

                    <h3 class="font-bold mb-2" style="color: #76533b;">
                        🔒 Paiement sécurisé
                    </h3>

                    <p class="text-sm text-gray-600">
                        Le paiement par Stripe sera bientôt disponible.
                        Aucun paiement réel n'est effectué actuellement.
                    </p>

                </div>

                <div class="mt-8 flex flex-wrap gap-3">

                    <a href="{{ route('commandes.show', $commande) }}"
                       class="inline-flex items-center px-5 py-3 rounded-xl font-semibold text-white"
                       style="background: #76533b;">
                        ← Retour à ma commande
                    </a>

                    <a href="{{ route('accueil') }}"
                       class="inline-flex items-center px-5 py-3 rounded-xl font-semibold"
                       style="background: #f1e8dc; color: #76533b;">
                        Continuer mes achats
                    </a>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
