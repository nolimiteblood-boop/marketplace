<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">Modifier ma boutique</h2>
    </x-slot>

    <div class="py-10" style="background:#111;min-height:80vh;color:#fff;">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl p-6 sm:p-8" style="background:#1c1c1c;border:1px solid #333;">
                <h1 class="text-2xl font-bold mb-2" style="color:#bd984e;">Classification de la boutique</h1>
                <p class="mb-6" style="color:#aaa;">Modifie le type, la catégorie principale et les spécialités affichés aux clients.</p>

                @if(session('success'))
                    <div class="p-4 mb-5 rounded-xl" style="background:#17351f;color:#b8e3c2;">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="p-4 mb-5 rounded-xl" style="background:#421f1f;color:#ffc9c9;">
                        <ul class="list-disc ml-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('commercant.boutique.update') }}">
                    @csrf
                    @method('PATCH')
                    @include('commercant._classification-boutique', [
                        'selectedSpecialites' => $boutique->specialites->modelKeys(),
                        'typeBoutique' => $boutique->type_boutique,
                        'categorieBoutiqueSelectionnee' => $boutique->categorie_boutique,
                    ])
                    <button type="submit" class="px-6 py-3 rounded-xl font-bold"
                            style="background:#bd984e;color:#111;">Enregistrer les modifications</button>
                </form>

                <a href="{{ route('commercant.dashboard') }}" class="inline-block mt-6" style="color:#bd984e;">
                    ← Retour au tableau de bord
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
