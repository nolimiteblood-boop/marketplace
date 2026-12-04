<?php

namespace App\Services;

use App\Models\DeliveryDestination;
use App\Models\DeliveryRate;
use App\Models\DeliverySetting;
use App\Models\Produit;
use Illuminate\Validation\ValidationException;

class DeliveryQuoteService
{
    /**
     * @param iterable<array{produit: Produit, quantite: int, prix_unitaire?: float}> $items
     * @return array{destination: DeliveryDestination, rate: DeliveryRate, fee: float, weight_grams: int, minimum_days: int, maximum_days: int}
     */
    public function quote(
        string $destinationCode,
        string $commune,
        string $mode,
        iterable $items,
        ?int $excludeOrderId = null,
        ?int $weightOverrideGrams = null
    ): array {
        if (strtolower((string) config('services.stripe.currency', 'eur')) !== 'eur') {
            throw ValidationException::withMessages([
                'livraison' => 'Le taux de change EUR fiable n’est pas configuré : aucun tarif ne peut être confirmé dans cette devise.',
            ]);
        }

        $destination = DeliveryDestination::query()
            ->where('code', strtoupper($destinationCode))
            ->where('active', true)
            ->first();

        if (!$destination) {
            throw ValidationException::withMessages([
                'destination_code' => 'Cette destination est inactive ou aucune solution de livraison fiable n’y est configurée.',
            ]);
        }

        if (!in_array($mode, ['normal', 'express'], true)) {
            throw ValidationException::withMessages([
                'delivery_mode' => 'Choisis un mode de livraison valide.',
            ]);
        }

        $products = collect($items);
        $weightGrams = 0;
        $preparationHours = 0;

        foreach ($products as $item) {
            $product = $item['produit'];
            $quantity = (int) $item['quantite'];

            if (
                $quantity < 1 ||
                !$product->weight_grams ||
                !$product->length_cm ||
                !$product->width_cm ||
                !$product->height_cm
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Le poids et les trois dimensions de chaque produit doivent être renseignés avant de calculer un devis.',
                ]);
            }

            if ($mode === 'express') {
                if (!$product->express_enabled) {
                    throw ValidationException::withMessages([
                        'delivery_mode' => 'Au moins un produit du panier n’est pas compatible avec la livraison express.',
                    ]);
                }

                $hours = match ($product->preparation_delay) {
                    'immediate' => 0,
                    'under_2h' => 2,
                    'few_hours' => 4,
                    '24h' => 24,
                    'custom' => $product->preparation_hours,
                    default => null,
                };

                if ($hours === null) {
                    throw ValidationException::withMessages([
                        'delivery_mode' => 'Le délai de préparation express d’un produit doit être précisé.',
                    ]);
                }

                $preparationHours = max($preparationHours, $hours);
            }

            $weightGrams += $product->weight_grams * $quantity;
        }

        if ($weightOverrideGrams !== null) {
            $weightGrams = $weightOverrideGrams;
        }

        $now = now(config('services.delivery.timezone', 'America/Martinique'));
        $weekday = $now->dayOfWeekIso;

        $rates = DeliveryRate::query()
            ->where('destination_id', $destination->id)
            ->where('origin_code', config('services.delivery.origin_code', 'MQ'))
            ->where('mode', $mode)
            ->where('active', true)
            ->where(function ($query) use ($commune) {
                $query->whereNull('commune')
                    ->orWhereRaw('LOWER(commune) = ?', [mb_strtolower(trim($commune))]);
            })
            ->where('min_weight_grams', '<=', $weightGrams)
            ->where('max_weight_grams', '>=', $weightGrams)
            ->lockForUpdate()
            ->get()
            ->sortByDesc(fn (DeliveryRate $rate) => $rate->commune !== null);

        foreach ($rates as $rate) {
            $days = $rate->service_days ?? [];
            $cutoffPassed = $rate->cutoff_time
                && $now->format('H:i:s') > $rate->cutoff_time;

            if (
                $rate->daily_capacity < 1 ||
                !$rate->cutoff_time ||
                !in_array($weekday, $days, true) ||
                $cutoffPassed ||
                $rate->minimum_days < 1 ||
                $rate->maximum_days < $rate->minimum_days
            ) {
                continue;
            }

            if ($mode === 'express' && $preparationHours > $rate->minimum_days * 24) {
                continue;
            }

            $usedCapacityQuery = $rate->commandes()
                ->whereDate('created_at', $now->toDateString())
                ->whereNotIn('statut_paiement', ['expire', 'rembourse', 'annulee']);

            if ($excludeOrderId) {
                $usedCapacityQuery->where('commandes.id', '!=', $excludeOrderId);
            }

            $usedCapacity = $usedCapacityQuery->count();

            if ($usedCapacity >= $rate->daily_capacity) {
                continue;
            }

            $kilograms = $weightGrams / 1000;
            $manualFee = (float) $rate->base_fee
                + ($kilograms * (float) $rate->fee_per_kg);
            $fee = round($manualFee * (1 + ((float) $rate->margin_percent / 100)), 2);

            if ($fee <= 0) {
                continue;
            }

            $subtotal = 0;
            foreach ($products as $item) {
                $subtotal += (float) ($item['prix_unitaire'] ?? $item['produit']->prix)
                    * (int) $item['quantite'];
            }

            $storedThreshold = DeliverySetting::query()
                ->where('key', 'free_threshold_eur')
                ->value('value');
            $freeThreshold = $storedThreshold === null
                ? (float) config('services.delivery.free_threshold_eur', 150)
                : (float) $storedThreshold;

            if ($freeThreshold < 0 || !is_finite($freeThreshold)) {
                throw new \RuntimeException('Le seuil de livraison gratuite configuré est invalide.');
            }

            return [
                'destination' => $destination,
                'rate' => $rate,
                'fee' => $subtotal >= $freeThreshold ? 0.0 : $fee,
                'weight_grams' => $weightGrams,
                'minimum_days' => $rate->minimum_days,
                'maximum_days' => $rate->maximum_days,
            ];
        }

        throw ValidationException::withMessages([
            'livraison' => 'Aucun devis manuel actif ne couvre cette commune, ce poids et ce créneau. Tarif à confirmer : la commande ne peut pas être validée.',
        ]);
    }
}
