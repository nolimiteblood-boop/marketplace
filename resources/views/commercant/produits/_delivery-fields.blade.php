<div class="champ">
    <label for="weight_grams">Poids unitaire (grammes) *</label>
    <input type="number" id="weight_grams" name="weight_grams"
           value="{{ old('weight_grams', $produit->weight_grams ?? '') }}"
           min="1" max="1000000" required>
    @error('weight_grams') <p class="erreur">{{ $message }}</p> @enderror
</div>

<div class="champ">
    <label>Dimensions unitaires (centimètres) *</label>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:10px;">
        @foreach(['length_cm' => 'Longueur', 'width_cm' => 'Largeur', 'height_cm' => 'Hauteur'] as $field => $label)
            <div>
                <input type="number" step="0.01" min="0.1" max="10000"
                       name="{{ $field }}" id="{{ $field }}"
                       value="{{ old($field, $produit->$field ?? '') }}"
                       aria-label="{{ $label }} (cm)" placeholder="{{ $label }} (cm)" required>
                @error($field) <p class="erreur">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>
</div>

<div class="champ">
    <label for="preparation_delay">Délai de préparation estimé *</label>
    <select name="preparation_delay" id="preparation_delay" required>
        @foreach(['immediate' => 'Immédiat', 'under_2h' => 'Moins de 2 heures', 'few_hours' => 'Quelques heures', '24h' => '24 heures', 'custom' => 'Personnalisé'] as $value => $label)
            <option value="{{ $value }}" @selected(old('preparation_delay', $produit->preparation_delay ?? '24h') === $value)>
                {{ $label }}
            </option>
        @endforeach
    </select>
    @error('preparation_delay') <p class="erreur">{{ $message }}</p> @enderror
</div>

<div class="champ">
    <label for="preparation_hours">Délai personnalisé (heures)</label>
    <input type="number" id="preparation_hours" name="preparation_hours"
           value="{{ old('preparation_hours', $produit->preparation_hours ?? '') }}"
           min="1" max="720">
    @error('preparation_hours') <p class="erreur">{{ $message }}</p> @enderror
</div>

<div class="champ">
    <input type="hidden" name="express_enabled" value="0">
    <label style="display:flex;align-items:center;gap:10px;">
        <input type="checkbox" name="express_enabled" value="1"
               @checked(old('express_enabled', $produit->express_enabled ?? false))>
        Produit compatible avec la livraison express
    </label>
    <p class="aide">La disponibilité reste soumise à la zone, aux horaires, à la capacité et au délai de préparation.</p>
    @error('express_enabled') <p class="erreur">{{ $message }}</p> @enderror
</div>
