
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color: #76533b;">
            📦 Détail de ma commande
        </h2>
    </x-slot>

    <div class="py-12" style="background: #f5f0e8; min-height: 80vh;">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white rounded-2xl shadow-sm p-6 sm:p-8">

                <h1 class="text-2xl font-bold mb-4" style="color: #76533b;">
                    Commande {{ $commande->numero }}
                </h1>

                <p class="text-gray-500 mb-6">
                    Passée le {{ $commande->created_at?->format('d/m/Y à H:i') }}
                </p>

                @if (session('success'))
                    <div class="bg-green-100 text-green-800 p-4 rounded-xl mb-5">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="bg-red-100 text-red-800 p-4 rounded-xl mb-5">
                        {{ session('error') }}
                    </div>
                @endif

                @if (session('info'))
                    <div class="bg-blue-100 text-blue-800 p-4 rounded-xl mb-5">
                        {{ session('info') }}
                    </div>
                @endif

                <div class="rounded-xl p-4 mb-6" style="background: #f8f3ed;">
                    <p class="text-gray-700">
                        <strong>Statut :</strong>
                        {{ str_replace('_', ' ', ucfirst($commande->statut)) }}
                    </p>

                    <p class="text-gray-700 mt-2">
                        <strong>Paiement :</strong>
                        {{ str_replace('_', ' ', ucfirst($commande->statut_paiement)) }}
                    </p>
                </div>

                <h2 class="text-lg font-bold mb-4" style="color: #76533b;">
                    🛍️ Produits commandés
                </h2>

                @forelse ($commande->lignes as $ligne)
                    <div class="flex justify-between items-center border-b py-4 gap-4">
                        <div>
                            <p class="font-semibold" style="color: #44352b;">
                                {{ $ligne->produit?->nom ?? 'Produit indisponible' }}
                            </p>

                            <p class="text-sm text-gray-500">
                                Quantité : {{ $ligne->quantite }}
                            </p>
                        </div>

                        <p class="font-bold" style="color: #76533b;">
                            {{ number_format((float) $ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                        </p>
                    </div>
                @empty
                    <p class="text-gray-500">
                        Aucun produit enregistré dans cette commande.
                    </p>
                @endforelse

                <div class="flex justify-between mt-6 pt-4 border-t">
                    <span class="text-lg font-bold" style="color: #44352b;">
                        Total de la commande
                    </span>

                    <span class="text-xl font-bold" style="color: #76533b;">
                        {{ number_format((float) $commande->total, 2, ',', ' ') }} €
                    </span>
                </div>

                <div class="mt-8 rounded-xl p-5" style="background: #f8f3ed;">
                    <h2 class="text-lg font-bold mb-3" style="color: #76533b;">
                        🚚 Confirmation de réception
                    </h2>

                    @if ($commande->livraison_confirmee)
                        <div class="bg-green-100 text-green-800 p-4 rounded-xl mb-4">
                            Livraison confirmée.

                            @if ($commande->livraison_confirmee_le)
                                <p class="mt-2">
                                    Le {{ $commande->livraison_confirmee_le->format('d/m/Y à H:i') }}
                                </p>
                            @endif

                            <p class="mt-2">
                                Confirmée par :
                                {{ $commande->livraison_confirmee_par === 'admin' ? 'L’administrateur' : 'Le client' }}
                            </p>
                        </div>

                        @if ($commande->paiementsBoutiques->contains(fn ($paiement) => $paiement->statut_paiement !== 'transfere'))
                            <p class="text-gray-600 mb-4">
                                Certains transferts aux boutiques restent à traiter.
                            </p>

                            <form method="POST"
                                  action="{{ route('commandes.confirmer-livraison', $commande) }}"
                                  onsubmit="return confirm('Relancer le traitement des transferts ?');">
                                @csrf

                                <button
                                    type="submit"
                                    class="px-6 py-3 rounded-xl text-white font-bold"
                                    style="background: #287a45;"
                                >
                                    Relancer les transferts
                                </button>
                            </form>
                        @else
                            <p class="text-green-700">
                                Tous les transferts sont enregistrés comme effectués.
                            </p>
                        @endif

                    @elseif ($commande->statut_paiement === 'paye')
                        <p class="text-gray-600 mb-4">
                            Lorsque tu as reçu ta commande, confirme sa réception
                            pour déclencher le traitement des transferts aux boutiques.
                        </p>

                        <form method="POST"
                              action="{{ route('commandes.confirmer-livraison', $commande) }}"
                              onsubmit="return confirm('Confirmer que tu as bien reçu cette commande ?');">
                            @csrf

                            <button
                                type="submit"
                                class="px-6 py-3 rounded-xl text-white font-bold"
                                style="background: #287a45;"
                            >
                                Confirmer la réception
                            </button>
                        </form>

                    @else
                        <p class="text-gray-500">
                            La confirmation sera disponible lorsque ton paiement sera validé.
                        </p>
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('commandes.index') }}"
                       class="inline-flex items-center px-5 py-3 rounded-xl font-semibold text-white"
                       style="background: #76533b;">
                        ← Mes commandes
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
