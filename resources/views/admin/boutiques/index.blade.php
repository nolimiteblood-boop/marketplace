<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">Gestion des boutiques</h2>
    </x-slot>

    <div class="py-10" style="background:#111;min-height:80vh;color:#fff;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl p-6" style="background:#1c1c1c;border:1px solid #333;">
                <h1 class="text-2xl font-bold mb-5" style="color:#bd984e;">Boutiques et spécialités</h1>

                <form method="GET" action="{{ route('admin.boutiques.index') }}" class="flex flex-col sm:flex-row gap-3 mb-6">
                    <label class="sr-only" for="categorie-boutique-filter">Filtrer par catégorie</label>
                    <select id="categorie-boutique-filter" name="categorie"
                            class="rounded-lg border-gray-600 bg-gray-900 text-white">
                        <option value="">Toutes les catégories</option>
                        @foreach($categoriesBoutique as $option)
                            <option value="{{ $option }}" @selected($categorie === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <button class="px-5 py-2 rounded-lg font-semibold" style="background:#bd984e;color:#111;">Filtrer</button>
                </form>

                @if(session('success'))
                    <p class="p-3 mb-4 rounded-lg" style="background:#17351f;color:#b8e3c2;">{{ session('success') }}</p>
                @endif

                <div class="space-y-4">
                    @forelse($boutiques as $boutique)
                        <article class="rounded-xl p-5" style="background:#151515;border:1px solid #333;">
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold">{{ $boutique->nom }}</h2>
                                    <p class="text-sm mt-1" style="color:#aaa;">
                                        {{ $boutique->utilisateur?->name ?? 'Compte inconnu' }}
                                        · {{ $boutique->type_boutique ? (config('marketplace.store_types.'.$boutique->type_boutique) ?? $boutique->type_boutique) : 'Type non renseigné' }}
                                    </p>
                                </div>
                                <span class="text-sm" style="color:#bd984e;">{{ $boutique->categorie_boutique ?? 'Catégorie non renseignée' }}</span>
                            </div>
                            <p class="mt-3 text-sm" style="color:#ccc;">
                                Spécialités : {{ $boutique->specialites->pluck('nom')->join(', ') ?: 'Aucune' }}
                            </p>
                            <p class="mt-2 text-sm" style="color:#aaa;">
                                Adresse privée :
                                @if($boutique->address_line_1)
                                    {{ $boutique->address_line_1 }}
                                    @if($boutique->address_line_2), {{ $boutique->address_line_2 }}@endif,
                                    {{ $boutique->address_postal_code }} {{ $boutique->address_city }},
                                    {{ $boutique->address_country }}
                                @else
                                    Non renseignée
                                @endif
                            </p>
                            <p class="mt-2 text-xs" style="color:#888;">{{ $boutique->produits_count }} produit(s) · {{ $boutique->statut }}</p>
                        </article>
                    @empty
                        <p class="py-8 text-center" style="color:#aaa;">Aucune boutique ne correspond à ce filtre.</p>
                    @endforelse
                </div>

                <div class="mt-6">{{ $boutiques->links() }}</div>
                <a href="{{ route('dashboard') }}" class="inline-block mt-5" style="color:#bd984e;">← Tableau de bord</a>
            </div>
        </div>
    </div>
</x-app-layout>
