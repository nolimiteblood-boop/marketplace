@php
    $valeursSpecialites = old('specialites', $selectedSpecialites ?? []);
    $valeursSpecialites = is_array($valeursSpecialites) ? array_map('strval', $valeursSpecialites) : [];
@endphp

<div class="mb-5">
    <label for="type_boutique" class="block font-semibold mb-2">Type de boutique *</label>
    <select id="type_boutique" name="type_boutique" required
            class="w-full rounded-xl border-gray-300 focus:border-amber-700 focus:ring-amber-700">
        <option value="">Choisir un type</option>
        @foreach($typesBoutique as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('type_boutique', $typeBoutique ?? '') === $valeur)>
                {{ $libelle }}
            </option>
        @endforeach
    </select>
    @error('type_boutique')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

<div class="mb-5">
    <label for="categorie_boutique" class="block font-semibold mb-2">Catégorie principale de la boutique *</label>
    <select id="categorie_boutique" name="categorie_boutique" required
            class="w-full rounded-xl border-gray-300 focus:border-amber-700 focus:ring-amber-700">
        <option value="">Choisir une catégorie</option>
        @foreach($categoriesBoutique as $categorieBoutique)
            <option value="{{ $categorieBoutique }}"
                @selected(old('categorie_boutique', $categorieBoutiqueSelectionnee ?? '') === $categorieBoutique)>
                {{ $categorieBoutique }}
            </option>
        @endforeach
    </select>
    @error('categorie_boutique')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

<fieldset class="mb-6">
    <legend class="block font-semibold mb-2">Spécialités * <span class="font-normal text-sm">(au moins une)</span></legend>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-gray-200 p-4">
        @foreach($specialites as $categorie)
            <label class="flex items-start gap-2">
                <input type="checkbox" name="specialites[]" value="{{ $categorie->id }}"
                       @checked(in_array((string) $categorie->id, $valeursSpecialites, true))
                       class="mt-1 rounded border-gray-300 text-amber-700 focus:ring-amber-700">
                <span>{{ $categorie->nom }} <small class="text-gray-500">(catégorie principale)</small></span>
            </label>
            @foreach($categorie->sousCategories as $sousCategorie)
                <label class="flex items-start gap-2 pl-5">
                    <input type="checkbox" name="specialites[]" value="{{ $sousCategorie->id }}"
                           @checked(in_array((string) $sousCategorie->id, $valeursSpecialites, true))
                           class="mt-1 rounded border-gray-300 text-amber-700 focus:ring-amber-700">
                    <span>{{ $sousCategorie->nom }}</span>
                </label>
            @endforeach
        @endforeach
    </div>
    @error('specialites')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    @error('specialites.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</fieldset>
