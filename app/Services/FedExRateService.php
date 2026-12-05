<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class FedExRateService
{
    public function isConfigured(bool $testMode): bool
    {
        $mode = $testMode ? 'sandbox' : 'production';

        return filled(config("services.fedex.{$mode}.client_id"))
            && filled(config("services.fedex.{$mode}.client_secret"))
            && filled(config("services.fedex.{$mode}.account_number"))
            && filled(config('services.delivery.fedex_origin_postal_code'))
            && filled(config('services.delivery.fedex_origin_city'))
            && filled(config('services.delivery.fedex_pickup_type'));
    }

    /**
     * @param  array<int, array{weight_grams: int, length_cm: float, width_cm: float, height_cm: float}>  $packages
     * @param  array<int, string>  $serviceTypes
     * @return array{amount: float, currency: string, service_code: string, service_name: string, quote_number: ?string, delivery_date: ?string}
     */
    public function quote(
        array $packages,
        string $destinationCode,
        string $destinationPostalCode,
        string $destinationCity,
        array $serviceTypes,
        string $shipDate,
        bool $testMode
    ): array {
        if (! $this->isConfigured($testMode)) {
            throw ValidationException::withMessages([
                'livraison' => 'FedEx n’est pas entièrement configuré pour le mode choisi. Aucun tarif ne peut être confirmé.',
            ]);
        }

        if (count($packages) < 1 || count($packages) > 99 || $serviceTypes === []) {
            throw ValidationException::withMessages([
                'livraison' => 'Les colis ou les services FedEx sélectionnés ne sont pas configurés pour un devis.',
            ]);
        }

        foreach ($packages as $package) {
            if (
                $package['weight_grams'] < 1 ||
                $package['length_cm'] <= 0 ||
                $package['width_cm'] <= 0 ||
                $package['height_cm'] <= 0
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'FedEx exige des colis avec poids et dimensions valides.',
                ]);
            }
        }

        $mode = $testMode ? 'sandbox' : 'production';
        $baseUrl = $testMode
            ? 'https://apis-sandbox.fedex.com'
            : 'https://apis.fedex.com';
        $token = $this->accessToken($mode);

        $requestPackages = array_map(fn (array $package) => [
            'weight' => [
                'units' => 'KG',
                'value' => max(0.1, ceil($package['weight_grams'] / 100) / 10),
            ],
            'dimensions' => [
                'length' => (int) ceil($package['length_cm']),
                'width' => (int) ceil($package['width_cm']),
                'height' => (int) ceil($package['height_cm']),
                'units' => 'CM',
            ],
        ], $packages);

        $payload = [
            'accountNumber' => [
                'value' => config("services.fedex.{$mode}.account_number"),
            ],
            'rateRequestControlParameters' => [
                'returnTransitTimes' => true,
            ],
            'carrierCodes' => ['FDXE'],
            'requestedShipment' => [
                'shipper' => [
                    'address' => [
                        'city' => config('services.delivery.fedex_origin_city'),
                        'postalCode' => config('services.delivery.fedex_origin_postal_code'),
                        'countryCode' => config('services.delivery.origin_code', 'MQ'),
                    ],
                ],
                'recipient' => [
                    'address' => [
                        'city' => $destinationCity,
                        'postalCode' => $destinationPostalCode,
                        'countryCode' => strtoupper($destinationCode),
                    ],
                ],
                'shipDateStamp' => $shipDate,
                'pickupType' => config('services.delivery.fedex_pickup_type'),
                'rateRequestType' => ['ACCOUNT'],
                'packagingType' => 'YOUR_PACKAGING',
                'totalPackageCount' => count($requestPackages),
                'requestedPackageLineItems' => $requestPackages,
            ],
        ];

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout(12)
                ->withHeaders(['X-locale' => 'en_US'])
                ->post($baseUrl.'/rate/v1/rates/quotes', $payload);
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'livraison' => 'Le service de devis FedEx est indisponible. Aucun prix ne peut être confirmé.',
            ]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'livraison' => 'FedEx n’a pas pu fournir de tarif pour cette destination et ces colis.',
            ]);
        }

        $replyDetails = $response->json('output.rateReplyDetails');
        if (! is_array($replyDetails)) {
            throw ValidationException::withMessages([
                'livraison' => 'La réponse tarifaire FedEx est invalide. Aucun prix ne peut être confirmé.',
            ]);
        }

        $candidates = [];
        foreach ($replyDetails as $detail) {
            $serviceCode = $detail['serviceType'] ?? null;
            if (! is_string($serviceCode) || ! in_array($serviceCode, $serviceTypes, true)) {
                continue;
            }

            foreach ($detail['ratedShipmentDetails'] ?? [] as $ratedDetail) {
                if (($ratedDetail['rateType'] ?? null) !== 'ACCOUNT') {
                    continue;
                }

                $amount = $ratedDetail['totalNetCharge'] ?? null;
                $currency = strtoupper((string) (
                    $ratedDetail['currency']
                    ?? $ratedDetail['shipmentRateDetail']['currency']
                    ?? ''
                ));

                if (
                    ! is_numeric($amount) ||
                    (float) $amount <= 0 ||
                    ! is_finite((float) $amount) ||
                    ! preg_match('/^[A-Z]{3}$/', $currency)
                ) {
                    continue;
                }

                $deliveryDate = $detail['operationalDetail']['commitDate'] ?? null;
                $deliveryDate = is_string($deliveryDate)
                    && strtotime($deliveryDate) !== false
                    ? CarbonImmutable::parse($deliveryDate)->toIso8601String()
                    : null;

                $candidates[] = [
                    'amount' => (float) $amount,
                    'currency' => $currency,
                    'service_code' => $serviceCode,
                    'service_name' => (string) (
                        $detail['serviceName']
                        ?? $detail['serviceDescription']['description']
                        ?? $serviceCode
                    ),
                    'quote_number' => isset($ratedDetail['quoteNumber'])
                        ? (string) $ratedDetail['quoteNumber']
                        : null,
                    'delivery_date' => $deliveryDate,
                ];
            }
        }

        if ($candidates === []) {
            throw ValidationException::withMessages([
                'livraison' => 'Aucun tarif FedEx de compte actif ne couvre les services sélectionnés.',
            ]);
        }

        usort($candidates, fn (array $left, array $right) => $left['amount'] <=> $right['amount']);

        return $candidates[0];
    }

    private function accessToken(string $mode): string
    {
        $clientId = (string) config("services.fedex.{$mode}.client_id");
        $cacheKey = 'delivery.fedex.token.'.hash('sha256', $mode.'|'.$clientId);

        return Cache::remember($cacheKey, now()->addMinutes(54), function () use ($mode) {
            $baseUrl = $mode === 'sandbox'
                ? 'https://apis-sandbox.fedex.com'
                : 'https://apis.fedex.com';

            try {
                $response = Http::asForm()
                    ->acceptJson()
                    ->timeout(10)
                    ->post($baseUrl.'/oauth/token', [
                        'grant_type' => 'client_credentials',
                        'client_id' => config("services.fedex.{$mode}.client_id"),
                        'client_secret' => config("services.fedex.{$mode}.client_secret"),
                    ]);
            } catch (ConnectionException) {
                throw ValidationException::withMessages([
                    'livraison' => 'L’authentification FedEx est indisponible. Aucun prix ne peut être confirmé.',
                ]);
            }

            $token = $response->json('access_token');
            $expiresIn = $response->json('expires_in');

            if (
                ! $response->successful() ||
                ! is_string($token) ||
                $token === '' ||
                ! is_numeric($expiresIn) ||
                (int) $expiresIn < 120
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'FedEx a refusé les identifiants API du mode sélectionné.',
                ]);
            }

            return $token;
        });
    }
}
