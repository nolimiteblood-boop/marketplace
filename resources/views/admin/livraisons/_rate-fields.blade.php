@php
    $firstDestinationId = collect($destinations)->flatten(1)->first()?->id;
    $current = fn ($key, $default = '') => old($key, $rate?->$key ?? $default);
    $selectedDays = old('service_days', $rate?->service_days ?? [1, 2, 3, 4, 5]);
    $destinationId = old('destination_id', $rate?->destination_id ?? $firstDestinationId);
    $cutoff = $current('cutoff_time', '12:00');
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;">
    <label>Destination
        <select name="destination_id" required style="display:block;width:100%;background:#111;color:#fff;padding:9px;">
            @foreach($destinations as $items)
                @foreach($items as $destination)
                    <option value="{{ $destination->id }}" @selected((string) $destinationId === (string) $destination->id)>{{ $destination->name }} ({{ $destination->code }})</option>
                @endforeach
            @endforeach
        </select>
    </label>
    <label>Mode
        <select name="mode" required style="display:block;width:100%;background:#111;color:#fff;padding:9px;">
            <option value="normal" @selected($current('mode', 'normal') === 'normal')>Normal</option>
            <option value="express" @selected($current('mode') === 'express')>Express</option>
        </select>
    </label>
    <label>Nom du service manuel<input name="label" required maxlength="120" value="{{ $current('label', 'Tarif manuel Marketplace') }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Commune exacte (vide = zone générale)<input name="commune" maxlength="100" value="{{ $current('commune') }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Poids minimum (g)<input type="number" name="min_weight_grams" min="0" required value="{{ $current('min_weight_grams', 0) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Poids maximum (g)<input type="number" name="max_weight_grams" min="1" required value="{{ $current('max_weight_grams', 30000) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Forfait fixe (EUR)<input type="number" step="0.01" min="0.01" name="base_fee" required value="{{ $current('base_fee', 1) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Prix par kg (EUR)<input type="number" step="0.01" min="0" name="fee_per_kg" required value="{{ $current('fee_per_kg', 0) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Marge (%)<input type="number" step="0.01" min="0" max="100" name="margin_percent" required value="{{ $current('margin_percent', 0) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Délai minimum (jours)<input type="number" min="1" max="365" name="minimum_days" required value="{{ $current('minimum_days', 1) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Délai maximum (jours)<input type="number" min="1" max="365" name="maximum_days" required value="{{ $current('maximum_days', 2) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Heure limite locale<input type="time" name="cutoff_time" required value="{{ substr($cutoff, 0, 5) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
    <label>Capacité maximale / jour<input type="number" min="1" name="daily_capacity" required value="{{ $current('daily_capacity', 1) }}" style="display:block;width:100%;background:#111;color:#fff;padding:9px;"></label>
</div>
<fieldset style="margin-top:12px;">
    <legend>Jours de service</legend>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        @foreach([1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'] as $day => $name)
            <label><input type="checkbox" name="service_days[]" value="{{ $day }}" @checked(in_array($day, array_map('intval', $selectedDays), true))> {{ $name }}</label>
        @endforeach
    </div>
</fieldset>
<label style="display:inline-flex;align-items:center;gap:8px;margin-top:12px;">
    <input type="hidden" name="active" value="0">
    <input type="checkbox" name="active" value="1" @checked((bool) $current('active', false))>
    Tarif actif
</label>
