
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#44352b] leading-tight">
            Paiement de ta commande
        </h2>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 py-8">

        <div class="bg-white shadow-sm rounded-lg overflow-hidden">

            <div class="p-6">

                @if(session('success'))
                    <div class="bg-green-100 text-green-800 p-4 rounded mb-4">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="bg-red-100 text-red-800 p-4 rounded mb-4">
                        {{ session('error') }}
                    </div>
                @endif

                <h3 class="text-lg font-bold text-[#44352b] mb-4">
                    Récapitulatif de la commande
                </h3>

                <p class="mb-2">
                    <strong>Numéro :</strong> {{ $commande->numero }}
                </p>

                <p class="mb-2">
                    <strong>Date :</strong>
                    {{ $commande->created_at->format('d/m/Y à H:i') }}
                </p>

                <p class="mb-4">
                    <strong>Montant total :</strong>
                    {{ number_format($commande->total, 2, ',', ' ') }} €
                </p>

                <hr class="my-4">

                <h3 class="font-bold mb-4">Produits commandés</h3>

                @foreach($commande->lignes as $ligne)
                    <div class="flex justify-between gap-4 mb-3">
                        <span>
                            {{ $ligne->produit->nom ?? 'Produit' }}
                            × {{ $ligne->quantite }}
                        </span>

                        <span class="font-medium">
                            {{ number_format($ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                        </span>
                    </div>
                @endforeach

                <hr class="my-4">

                <div class="flex justify-between text-lg font-bold mb-6">
                    <span>Total à payer</span>
                    <span>
                        {{ number_format($commande->total, 2, ',', ' ') }} €
                    </span>
                </div>

                @if($commande->statut_paiement === 'en_attente')

                    @if(config('services.stripe.secret'))

                        <div class="bg-blue-100 text-blue-800 p-4 rounded mb-4">
                            Tu vas être redirigé vers la page de paiement sécurisé Stripe.
                        </div>

                        <form action="{{ route('paiements.checkout', $commande) }}"
                              method="POST">
                            @csrf

                            <button type="submit"
                                    class="w-full bg-[#76533b] hover:bg-[#44352b] text-white font-bold py-3 px-4 rounded">
                                Confirmer et payer
                            </button>
                        </form>

                    @else

                        <div class="bg-yellow-100 text-yellow-800 p-4 rounded mb-4">
                            Stripe n'est pas encore configuré.
                            Aucun paiement ne peut être effectué pour le moment.
                        </div>

                        <button type="button"
                                disabled
                                class="w-full bg-gray-400 text-white font-bold py-3 px-4 rounded cursor-not-allowed">
                            Paiement bientôt disponible
                        </button>

                    @endif

                @elseif($commande->statut_paiement === 'paye')

                    <div class="bg-green-100 text-green-800 p-4 rounded">
                        Cette commande a déjà été payée.
                    </div>

                @else

                    <div class="bg-yellow-100 text-yellow-800 p-4 rounded">
                        Cette commande ne peut plus être payée.
                    </div>

                @endif

                <a href="{{ route('commandes.show', $commande) }}"
                   class="inline-block mt-5 border border-[#76533b] text-[#76533b] px-4 py-2 rounded hover:bg-[#f5f0e8]">
                    Retour à ma commande
                </a>

            </div>
        </div>
    </div>

</x-app-layout>
