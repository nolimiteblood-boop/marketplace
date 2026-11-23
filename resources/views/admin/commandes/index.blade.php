
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#44352b] leading-tight">
            📦 Gestion des commandes
        </h2>
    </x-slot>

    <div class="py-10" style="background-color: #f5f0e8; min-height: 80vh;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <h1 class="text-2xl font-bold text-[#44352b]">
                    Toutes les commandes
                </h1>

                <p class="text-gray-600 mt-2">
                    Consulte et suis les commandes passées par les clients.
                </p>

                <div class="mt-4 text-sm text-gray-700">
                    Nombre total de commandes :
                    <strong>{{ $commandes->count() }}</strong>
                </div>
            </div>

            @if (session('success'))
                <div class="bg-green-100 text-green-800 p-4 rounded-lg mb-5">
                    {{ session('success') }}
                </div>
            @endif

            @if ($commandes->isEmpty())
                <div class="bg-white rounded-xl shadow-sm p-10 text-center">
                    <div class="text-5xl mb-4">📦</div>

                    <h3 class="text-xl font-bold text-[#44352b]">
                        Aucune commande pour le moment
                    </h3>

                    <p class="text-gray-600 mt-2">
                        Les commandes des clients apparaîtront ici.
                    </p>
                </div>
            @else
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-[#76533b] text-white">
                                <tr>
                                    <th class="p-4">Numéro</th>
                                    <th class="p-4">Client</th>
                                    <th class="p-4">Date</th>
                                    <th class="p-4">Total</th>
                                    <th class="p-4">Statut</th>
                                    <th class="p-4">Paiement</th>
                                    <th class="p-4">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($commandes as $commande)
                                    <tr class="border-b hover:bg-[#faf7f2]">

                                        <td class="p-4 font-semibold text-[#44352b]">
                                            {{ $commande->numero }}
                                        </td>

                                        <td class="p-4">
                                            {{ $commande->utilisateur?->name ?? 'Client inconnu' }}
                                        </td>

                                        <td class="p-4">
                                            {{ $commande->created_at?->format('d/m/Y H:i') }}
                                        </td>

                                        <td class="p-4 font-semibold">
                                            {{ number_format((float) $commande->total, 2, ',', ' ') }} €
                                        </td>

                                        <td class="p-4">
                                            <span class="px-3 py-1 rounded-full text-sm bg-[#f5f0e8] text-[#76533b]">
                                                {{ $commande->statut }}
                                            </span>
                                        </td>

                                        <td class="p-4">
                                            {{ $commande->statut_paiement }}
                                        </td>

                                        <td class="p-4">
                                            <a
                                                href="{{ route('admin.commandes.show', $commande) }}"
                                                style="display: inline-block; background-color: #76533b; color: white; padding: 10px 18px; border-radius: 8px; font-weight: bold; text-decoration: none; white-space: nowrap;"
                                            >
                                                Voir détails
                                            </a>
                                        </td>

                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="mt-6">
                <a href="{{ route('dashboard') }}"
                   class="text-[#76533b] hover:underline font-semibold">
                    ← Retour au tableau de bord
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
