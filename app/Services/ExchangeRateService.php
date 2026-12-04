<?php

namespace App\Services;

use App\Models\DeliverySetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ExchangeRateService
{
    /**
     * @return array{currency: string, rate_to_eur: string, observed_at: string, source: string}
     */
    public function rateToEur(string $currency): array
    {
        $currency = strtoupper($currency);

        if ($currency === 'EUR') {
            return [
                'currency' => 'EUR',
                'rate_to_eur' => '1.0000000000',
                'observed_at' => now('UTC')->toIso8601String(),
                'source' => 'identity',
            ];
        }

        $fxEnabled = DeliverySetting::query()
            ->where('key', 'fx_enabled')
            ->value('value');
        $fxEnabled = $fxEnabled === null
            ? config('services.delivery.fx_enabled')
            : $fxEnabled === '1';

        if (! $fxEnabled) {
            throw ValidationException::withMessages([
                'livraison' => 'Les conversions de devise sont désactivées. Le paiement dans cette devise ne peut pas être confirmé.',
            ]);
        }

        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw ValidationException::withMessages([
                'livraison' => 'Le code devise ne peut pas être converti de façon fiable.',
            ]);
        }

        return Cache::remember(
            'delivery.fx.ecb.'.$currency,
            now()->addHour(),
            fn () => $this->fetchEcbRate($currency)
        );
    }

    /**
     * @return array{currency: string, rate_to_eur: string, observed_at: string, source: string}
     */
    private function fetchEcbRate(string $currency): array
    {
        try {
            $response = Http::accept('application/xml')
                ->timeout(8)
                ->get('https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml');
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'livraison' => 'Le service de taux de change de la BCE est indisponible. Aucun prix ne peut être confirmé.',
            ]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'livraison' => 'Le service de taux de change de la BCE est indisponible. Aucun prix ne peut être confirmé.',
            ]);
        }

        $previousErrorSetting = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string(
                $response->body(),
                \SimpleXMLElement::class,
                LIBXML_NONET | LIBXML_NOBLANKS
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        if (! $xml instanceof \SimpleXMLElement) {
            throw ValidationException::withMessages([
                'livraison' => 'La réponse de change de la BCE est invalide. Aucun prix ne peut être confirmé.',
            ]);
        }

        $dateNodes = $xml->xpath('//*[local-name()="Cube" and @time]');
        $rateNodes = $xml->xpath(
            '//*[local-name()="Cube" and @currency and @rate]'
        );
        $observedDate = isset($dateNodes[0]['time'])
            ? (string) $dateNodes[0]['time']
            : null;
        $foreignPerEur = null;

        foreach ($rateNodes ?: [] as $node) {
            if ((string) $node['currency'] === $currency) {
                $foreignPerEur = (float) $node['rate'];
                break;
            }
        }

        if (! $observedDate || ! $foreignPerEur || ! is_finite($foreignPerEur)) {
            throw ValidationException::withMessages([
                'livraison' => 'Aucun taux de change BCE valide n’est disponible pour cette devise.',
            ]);
        }

        try {
            $observedAt = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $observedDate,
                'UTC'
            );
        } catch (\Throwable) {
            $observedAt = null;
        }

        $maximumAgeHours = (int) config('services.delivery.fx_max_age_hours', 120);
        $now = CarbonImmutable::now('UTC');

        if (
            ! $observedAt ||
            $maximumAgeHours < 1 ||
            $observedAt->lt($now->subHours($maximumAgeHours)) ||
            $observedAt->gt($now->addDay())
        ) {
            throw ValidationException::withMessages([
                'livraison' => 'Le taux de change BCE est trop ancien ou daté de façon invalide. Aucun prix ne peut être confirmé.',
            ]);
        }

        return [
            'currency' => $currency,
            'rate_to_eur' => number_format(1 / $foreignPerEur, 10, '.', ''),
            'observed_at' => $observedAt->toIso8601String(),
            'source' => 'ecb',
        ];
    }
}
