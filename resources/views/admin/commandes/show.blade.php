
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#44352b] leading-tight">
            📦 Détail de la commande
        </h2>
    </x-slot>

    <div class="py-10" style="background-color: #f5f0e8; min-height: 80vh;">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <div class="flex flex-col sm:flex-row justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-[#44352b]">
                            Commande {{ $commande->numero }}
                        </h1>

                        <p class="text-gray-600 mt-2">
                            Passée le
                            {{ $commande->created_at?->format('d/m/Y à H:i') }}
                        </p>
                    </div>

                    <a href="{{ route('admin.commandes.index') }}"
                       class="text-[#76533b] font-semibold hover:underline">
                        ← Retour aux commandes
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-[#44352b] mb-4">
                        👤 Informations du client
                    </h2>

                    <p class="text-gray-700">
                        <strong>Nom :</strong>
                        {{ $commande->utilisateur?->name ?? 'Client inconnu' }}
                    </p>

                    <p class="text-gray-700 mt-2">
                        <strong>Email :</strong>
                        {{ $commande->utilisateur?->email ?? 'Non disponible' }}
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-[#44352b] mb-4">
                        🚚 Adresse de livraison
                    </h2>

                    @if ($commande->adresseLivraison)
                        <p class="text-gray-700">
                            {{ $commande->adresseLivraison->nom_complet }}
                        </p>

                        <p class="text-gray-700 mt-2">
                            {{ $commande->adresseLivraison->adresse }}
                        </p>

                        <p class="text-gray-700">
                            {{ $commande->adresseLivraison->code_postal }}
                            {{ $commande->adresseLivraison->ville }}
                        </p>

                        <p class="text-gray-700">
                            {{ $commande->adresseLivraison->pays }}
                        </p>

                        <p class="text-gray-700 mt-2">
                            Téléphone :
                            {{ $commande->adresseLivraison->telephone }}
                        </p>
                    @else
                        <p class="text-gray-500">
                            Aucune adresse de livraison disponible.
                        </p>
                    @endif
                </div>

            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <h2 class="text-lg font-bold text-[#44352b] mb-4">
                    🛍️ Produits commandés
                </h2>

                @forelse ($commande->lignes as $ligne)
                    <div class="flex justify-between items-center border-b py-4 gap-4">
                        <div>
                            <p class="font-semibold text-[#44352b]">
                                {{ $ligne->nom_produit ?? 'Produit' }}
                            </p>

                            <p class="text-sm text-gray-600">
                                Quantité : {{ $ligne->quantite }}
                            </p>
                        </div>

                        <p class="font-semibold text-[#76533b]">
                            {{ number_format((float) $ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                        </p>
                    </div>
                @empty
                    <p class="text-gray-500">
                        Aucun produit enregistré dans cette commande.
                    </p>
                @endforelse

                <div class="flex justify-between items-center mt-6 text-xl font-bold text-[#44352b]">
                    <span>Total de la commande</span>

                    <span>
                        {{ number_format((float) $commande->total, 2, ',', ' ') }} €
                    </span>
                </div>
            </div>

            
<div class="bg-white rounded-xl shadow-sm p-6">
    <h2 class="text-lg font-bold text-[#44352b] mb-4">
        📋 Gestion du statut de la commande
    </h2>

    @if (session('success'))
        <div class="bg-green-100 text-green-800 p-4 rounded-lg mb-5">
            {{ session('success') }}
        </div>
    @endif

    <p class="text-gray-700 mb-2">
        <strong>Statut actuel :</strong>
        {{ $commande->statut }}
    </p>

    <p class="text-gray-700 mb-5">
        <strong>Statut du paiement :</strong>
        {{ $commande->statut_paiement }}
    </p>

    <form method="POST"
          action="{{ route('admin.commandes.updateStatut', $commande) }}">
        @csrf
        @method('PATCH')

        <label for="statut" class="block font-semibold text-[#44352b] mb-2">
            Modifier le statut de la commande
        </label>

        <select
            name="statut"
            id="statut"
            class="w-full border-gray-300 rounded-lg mb-4"
            required
        >
            <option value="en_attente" @selected($commande->statut === 'en_attente')>
                En attente
            </option>

            <option value="confirmee" @selected($commande->statut === 'confirmee')>
                Confirmée
            </option>

            <option value="en_preparation" @selected($commande->statut === 'en_preparation')>
                En préparation
            </option>

            <option value="expediee" @selected($commande->statut === 'expediee')>
                Expédiée
            </option>

            <option value="livree" @selected($commande->statut === 'livree')>
                Livrée
            </option>

            <option value="annulee" @selected($commande->statut === 'annulee')>
                Annulée
            </option>
        </select>

        @error('statut')
            <p class="text-red-600 text-sm mb-3">{{ $message }}</p>
        @enderror

        <button
            type="submit"
            style="background-color: #76533b; color: white; padding: 10px 20px; border-radius: 8px; font-weight: bold;"
        >
            Enregistrer le statut
        </button>
    </form>
</div>

</x-app-layout>
