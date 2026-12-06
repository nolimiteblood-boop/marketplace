<?php

namespace App\Services;

use App\Models\DeliveryDestination;
use App\Models\DeliveryRate;
use App\Models\DeliverySetting;
use App\Models\Produit;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DeliveryQuoteService
{
    public function __construct(
        private readonly ExchangeRateService $exchangeRateService,
        private readonly FedExRateService $fedExRateService
    ) {}

    /**
     * @param  iterable<array{produit: Produit, quantite: int, prix_unitaire?: float}>  $items
     * @param  array<int, array{weight_grams: int, length_cm: float, width_cm: float, height_cm: float}>|null  $packageOverrides
     * @return array{
     *     destination: DeliveryDestination,
     *     rate: DeliveryRate,
     *     fee: float,
     *     weight_grams: int,
     *     minimum_days: int,
     *     maximum_days: int,
     *     provider: string,
     *     carrier_name: ?string,
     *     service_code: ?string,
     *     service_name: ?string,
     *     provider_quote_id: ?string,
     *     provider_amount: ?float,
     *     provider_currency: ?string,
     *     provider_fx_rate_to_eur: ?string,
     *     provider_fx_observed_at: ?string,
     *     delivery_date: ?string,
     *     fx: array{currency: string, rate_to_eur: string, observed_at: string, source: string}
     * }
     */
    public function quote(
        string $destinationCode,
        string $commune,
        string $mode,
        iterable $items,
        ?int $excludeOrderId = null,
        ?int $weightOverrideGrams = null,
        ?string $destinationPostalCode = null,
        ?array $packageOverrides = null,
        bool $useCarrierRates = true
    ): array {
        $currency = strtoupper((string) config('services.stripe.currency', 'eur'));
        $fx = $this->exchangeRateService->rateToEur($currency);
        $fxRateToEur = (float) $fx['rate_to_eur'];

        if ($fxRateToEur <= 0 || ! is_finite($fxRateToEur)) {
            throw new \RuntimeException('Le taux de change configuré est invalide.');
        }

        $destination = DeliveryDestination::query()
            ->where('code', strtoupper($destinationCode))
            ->where('active', true)
            ->first();

        if (! $destination) {
            throw ValidationException::withMessages([
                'destination_code' => 'Cette destination est inactive ou aucune solution de livraison fiable n’y est configurée.',
            ]);
        }

        if (! in_array($mode, ['normal', 'express'], true)) {
            throw ValidationException::withMessages([
                'delivery_mode' => 'Choisis un mode de livraison valide.',
            ]);
        }

        $fedExEnabled = DeliverySetting::query()
            ->where('key', 'fedex_enabled')
            ->value('value') === '1';
        $useFedEx = $fedExEnabled && $useCarrierRates;
        $products = collect($items);
        $weightGrams = 0;
        $preparationHours = 0;
        $subtotal = 0;

        foreach ($products as $item) {
            $product = $item['produit'];
            $quantity = (int) $item['quantite'];

            if (
                $quantity < 1 ||
                ! $product->weight_grams
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Le poids de chaque produit doit être renseigné pour appliquer le tarif de livraison.',
                ]);
            }

            if (
                $useFedEx &&
                (! $product->length_cm || ! $product->width_cm || ! $product->height_cm)
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Les trois dimensions de chaque produit doivent être renseignées pour le transporteur.',
                ]);
            }

            if ($mode === 'express') {
                if (! $product->express_enabled) {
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
            $subtotal += (float) ($item['prix_unitaire'] ?? $product->prix) * $quantity;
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

        $storedThreshold = DeliverySetting::query()
            ->where('key', 'free_threshold_eur')
            ->value('value');
        $freeThreshold = $storedThreshold === null
            ? (float) config('services.delivery.free_threshold_eur', 150)
            : (float) $storedThreshold;

        if ($freeThreshold < 0 || ! is_finite($freeThreshold)) {
            throw new \RuntimeException('Le seuil de livraison gratuite configuré est invalide.');
        }

        $subtotalEur = $subtotal * $fxRateToEur;
        $freeDelivery = $subtotalEur >= $freeThreshold;
        foreach ($rates as $rate) {
            $days = $rate->service_days ?? [];
            $cutoffPassed = $rate->cutoff_time
                && $now->format('H:i:s') > $rate->cutoff_time;

            if (
                $rate->daily_capacity < 1 ||
                ! $rate->cutoff_time ||
                ! in_array($weekday, $days, true) ||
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

            if ($usedCapacityQuery->count() >= $rate->daily_capacity) {
                continue;
            }

            if ($useFedEx) {
                return $this->fedExQuote(
                    $destination,
                    $rate,
                    $products,
                    $mode,
                    $commune,
                    $destinationPostalCode,
                    $packageOverrides,
                    $weightGrams,
                    $preparationHours,
                    $freeDelivery,
                    $fx
                );
            }

            $feeEur = (
                (float) $rate->base_fee
                + (($weightGrams / 1000) * (float) $rate->fee_per_kg)
            ) * (1 + ((float) $rate->margin_percent / 100));
            $fee = round($feeEur / $fxRateToEur, 2);

            if ($fee <= 0) {
                continue;
            }

            return [
                'destination' => $destination,
                'rate' => $rate,
                'fee' => $freeDelivery ? 0.0 : $fee,
                'weight_grams' => $weightGrams,
                'minimum_days' => $rate->minimum_days,
                'maximum_days' => $rate->maximum_days,
                'provider' => 'manual',
                'carrier_name' => null,
                'service_code' => null,
                'service_name' => null,
                'provider_quote_id' => null,
                'provider_amount' => null,
                'provider_currency' => null,
                'provider_fx_rate_to_eur' => null,
                'provider_fx_observed_at' => null,
                'delivery_date' => null,
                'fx' => $fx,
            ];
        }

        throw ValidationException::withMessages([
            'livraison' => 'Aucun tarif actif ne couvre cette commune, ce poids et ce créneau. La livraison n’est pas disponible pour cette adresse.',
        ]);
    }

    private function fedExQuote(
        DeliveryDestination $destination,
        DeliveryRate $policy,
        Collection $items,
        string $mode,
        string $commune,
        ?string $destinationPostalCode,
        ?array $packageOverrides,
        int $weightGrams,
        int $preparationHours,
        bool $freeDelivery,
        array $fx
    ): array {
        if (! $destinationPostalCode) {
            throw ValidationException::withMessages([
                'code_postal' => 'FedEx exige un code postal de destination pour établir un tarif réel.',
            ]);
        }

        $testMode = DeliverySetting::query()
            ->where('key', 'fedex_test_mode')
            ->value('value') !== '0';
        $serviceSettingKey = $mode === 'express'
            ? 'fedex_express_service_types'
            : 'fedex_normal_service_types';
        $serviceTypes = json_decode(
            (string) DeliverySetting::query()
                ->where('key', $serviceSettingKey)
                ->value('value'),
            true
        );

        if (! is_array($serviceTypes) || $serviceTypes === []) {
            throw ValidationException::withMessages([
                'livraison' => 'Aucun service FedEx n’est configuré pour ce mode de livraison.',
            ]);
        }

        $packages = [];
        foreach ($items as $item) {
            $product = $item['produit'];
            for ($unit = 0; $unit < (int) $item['quantite']; $unit++) {
                $packages[] = [
                    'weight_grams' => (int) $product->weight_grams,
                    'length_cm' => (float) $product->length_cm,
                    'width_cm' => (float) $product->width_cm,
                    'height_cm' => (float) $product->height_cm,
                ];
            }
        }

        $packages = $packageOverrides ?? $packages;
        $shipDate = now(config('services.delivery.timezone', 'America/Martinique'))
            ->addHours(max(24, $preparationHours))
            ->toDateString();
        $carrierQuote = $this->fedExRateService->quote(
            $packages,
            $destination->code,
            $destinationPostalCode,
            $commune,
            $serviceTypes,
            $shipDate,
            $testMode
        );
        $providerFx = $this->exchangeRateService->rateToEur($carrierQuote['currency']);
        $marginPercent = (float) (
            DeliverySetting::query()
                ->where('key', 'fedex_margin_percent')
                ->value('value') ?? 0
        );

        if ($marginPercent < 0 || $marginPercent > 100 || ! is_finite($marginPercent)) {
            throw new \RuntimeException('La marge FedEx configurée est invalide.');
        }

        $rateEur = $carrierQuote['amount'] * (float) $providerFx['rate_to_eur'];
        $feeEur = $rateEur * (1 + ($marginPercent / 100));
        $fee = round($feeEur / (float) $fx['rate_to_eur'], 2);

        return [
            'destination' => $destination,
            'rate' => $policy,
            'fee' => $freeDelivery ? 0.0 : $fee,
            'weight_grams' => $weightGrams,
            'minimum_days' => $policy->minimum_days,
            'maximum_days' => $policy->maximum_days,
            'provider' => 'fedex',
            'carrier_name' => 'FedEx',
            'service_code' => $carrierQuote['service_code'],
            'service_name' => $carrierQuote['service_name'],
            'provider_quote_id' => $carrierQuote['quote_number'],
            'provider_amount' => $carrierQuote['amount'],
            'provider_currency' => $carrierQuote['currency'],
            'provider_fx_rate_to_eur' => $providerFx['rate_to_eur'],
            'provider_fx_observed_at' => $providerFx['observed_at'],
            'delivery_date' => $carrierQuote['delivery_date'],
            'fx' => $fx,
        ];
    }
}
