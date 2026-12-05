<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\DeliveryDestination;
use App\Models\DeliveryEvent;
use App\Models\DeliveryPackage;
use App\Models\DeliveryPackageLine;
use App\Models\DeliveryRate;
use App\Models\DeliverySetting;
use App\Notifications\DeliveryMilestoneNotification;
use App\Notifications\StatutCommandeModifie;
use App\Services\DeliveryQuoteService;
use App\Services\FedExRateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommandeController extends Controller
{
    // Afficher toutes les commandes
    public function index()
    {
        $commandes = Commande::with([
            'utilisateur',
            'lignes',
            'adresseLivraison',
        ])->latest()->get();

        return view('admin.commandes.index', compact('commandes'));
    }

    // Afficher le détail d'une commande
    public function show(Commande $commande)
    {
        $commande->load([
            'utilisateur',
            'lignes',
            'adresseLivraison',
            'paiementsBoutiques',
            'deliveryDestination',
            'deliveryRate',
            'deliveryPackages.boutique',
            'deliveryPackages.lignes.ligneCommande.produit',
            'deliveryEvents',
        ]);

        return view('admin.commandes.show', compact('commande'));
    }

    public function livraisons()
    {
        $packages = DeliveryPackage::with([
            'commande.utilisateur',
            'commande.adresseLivraison',
            'boutique',
            'lignes.ligneCommande.produit',
        ])->latest()->paginate(40);

        return view('admin.livraisons.index', compact('packages'));
    }

    public function configurationLivraison(FedExRateService $fedExRateService)
    {
        $destinations = DeliveryDestination::with('rates')
            ->orderBy('region')
            ->orderBy('name')
            ->get()
            ->groupBy('region');
        $freeThreshold = (float) DeliverySetting::query()
            ->where('key', 'free_threshold_eur')
            ->value('value');
        $deliverySettings = DeliverySetting::query()
            ->whereIn('key', [
                'fx_enabled',
                'fedex_enabled',
                'fedex_test_mode',
                'fedex_margin_percent',
                'fedex_normal_service_types',
                'fedex_express_service_types',
            ])
            ->pluck('value', 'key');
        $fedexConfigured = [
            'sandbox' => $fedExRateService->isConfigured(true),
            'production' => $fedExRateService->isConfigured(false),
        ];

        return view('admin.livraisons.configuration', compact(
            'destinations',
            'freeThreshold',
            'deliverySettings',
            'fedexConfigured'
        ));
    }

    public function updateSeuilGratuit(Request $request)
    {
        $data = $request->validate([
            'free_threshold_eur' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        DeliverySetting::updateOrCreate(
            ['key' => 'free_threshold_eur'],
            ['value' => number_format((float) $data['free_threshold_eur'], 2, '.', '')]
        );

        return back()->with('success', 'Seuil de livraison gratuite mis à jour. Il porte uniquement sur le sous-total des produits en EUR.');
    }

    public function updateProviderConfiguration(Request $request, FedExRateService $fedExRateService)
    {
        $data = $request->validate([
            'fx_enabled' => ['required', 'boolean'],
            'fedex_enabled' => ['required', 'boolean'],
            'fedex_test_mode' => ['required', 'boolean'],
            'fedex_margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'fedex_normal_service_types' => ['nullable', 'string', 'max:500'],
            'fedex_express_service_types' => ['nullable', 'string', 'max:500'],
        ]);

        $normalServices = $this->parseFedexServiceTypes($data['fedex_normal_service_types'] ?? '');
        $expressServices = $this->parseFedexServiceTypes($data['fedex_express_service_types'] ?? '');
        $testMode = (bool) $data['fedex_test_mode'];

        if ($data['fedex_enabled'] && ! $fedExRateService->isConfigured($testMode)) {
            throw ValidationException::withMessages([
                'fedex_enabled' => 'Le mode FedEx choisi n’est pas entièrement configuré dans les variables d’environnement.',
            ]);
        }

        if ($data['fedex_enabled'] && $normalServices === [] && $expressServices === []) {
            throw ValidationException::withMessages([
                'fedex_normal_service_types' => 'Sélectionne au moins un service FedEx avant d’activer l’adaptateur.',
            ]);
        }

        foreach ([
            'fx_enabled' => $data['fx_enabled'] ? '1' : '0',
            'fedex_enabled' => $data['fedex_enabled'] ? '1' : '0',
            'fedex_test_mode' => $testMode ? '1' : '0',
            'fedex_margin_percent' => number_format((float) $data['fedex_margin_percent'], 2, '.', ''),
            'fedex_normal_service_types' => json_encode($normalServices, JSON_THROW_ON_ERROR),
            'fedex_express_service_types' => json_encode($expressServices, JSON_THROW_ON_ERROR),
        ] as $key => $value) {
            DeliverySetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'Configuration du change et de FedEx enregistrée. Les identifiants restent uniquement dans l’environnement.');
    }

    private function parseFedexServiceTypes(string $serviceTypes): array
    {
        $types = array_values(array_unique(array_filter(array_map(
            static fn (string $type): string => strtoupper(trim($type)),
            explode(',', $serviceTypes)
        ))));

        foreach ($types as $type) {
            if (! preg_match('/^[A-Z0-9_]{2,50}$/', $type)) {
                throw ValidationException::withMessages([
                    'fedex_normal_service_types' => 'Les codes de services FedEx doivent être des identifiants séparés par des virgules.',
                ]);
            }
        }

        return $types;
    }

    public function updateDestination(Request $request, DeliveryDestination $destination)
    {
        $data = $request->validate([
            'active' => ['required', 'boolean'],
            'customs_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $destination->update($data);

        return back()->with('success', 'Destination mise à jour. Elle ne sera proposée que si un tarif actif la couvre.');
    }

    public function storeTarifLivraison(Request $request)
    {
        $data = $this->validatedTarif($request);
        $rate = DeliveryRate::create($data);

        $rate->destination()->update(['active' => true]);

        return back()->with('success', 'Tarif manuel enregistré; la zone est proposée uniquement si ce tarif est actif.');
    }

    public function updateTarifLivraison(Request $request, DeliveryRate $rate)
    {
        $data = $this->validatedTarif($request);
        $rate->update($data);
        $rate->destination()->update(['active' => true]);

        return back()->with('success', 'Tarif manuel mis à jour.');
    }

    private function validatedTarif(Request $request): array
    {
        $data = $request->validate([
            'destination_id' => ['required', 'integer', Rule::exists('delivery_destinations', 'id')],
            'mode' => ['required', Rule::in(['normal', 'express'])],
            'label' => ['required', 'string', 'max:120'],
            'commune' => ['nullable', 'string', 'max:100'],
            'min_weight_grams' => ['required', 'integer', 'min:0'],
            'max_weight_grams' => ['required', 'integer', 'gt:min_weight_grams', 'max:1000000'],
            'base_fee' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'fee_per_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'minimum_days' => ['required', 'integer', 'min:1', 'max:365'],
            'maximum_days' => ['required', 'integer', 'gte:minimum_days', 'max:365'],
            'cutoff_time' => ['required', 'date_format:H:i'],
            'service_days' => ['required', 'array', 'min:1'],
            'service_days.*' => ['required', 'integer', 'between:1,7'],
            'daily_capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['origin_code'] = config('services.delivery.origin_code', 'MQ');
        $data['commune'] = filled($data['commune'] ?? null) ? trim($data['commune']) : null;
        $data['service_days'] = array_values(array_unique(array_map('intval', $data['service_days'])));
        $data['active'] = $request->boolean('active');

        return $data;
    }

    public function recupererColis(DeliveryPackage $package)
    {
        $event = DB::transaction(function () use ($package) {
            $package = DeliveryPackage::whereKey($package->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($package->status !== 'ready_for_pickup') {
                throw ValidationException::withMessages([
                    'colis' => 'Seul un colis marqué prêt par son commerçant peut être récupéré.',
                ]);
            }

            $package->update([
                'status' => 'picked_up',
                'picked_up_at' => now(),
                'picked_up_by' => auth()->id(),
            ]);

            return DeliveryEvent::create([
                'commande_id' => $package->commande_id,
                'package_id' => $package->id,
                'stage' => 'picked_up',
                'actor_id' => auth()->id(),
                'actor_label' => 'Marketplace',
                'details' => 'Récupération physique confirmée par un administrateur.',
                'occurred_at' => now(),
            ]);
        });

        DeliveryPackage::with('commande.utilisateur')->find($package->id)
            ?->commande?->utilisateur?->notify(new DeliveryMilestoneNotification($event));

        return back()->with('success', 'Récupération du colis enregistrée.');
    }

    public function updateColis(Request $request, DeliveryPackage $package)
    {
        $data = $request->validate([
            'weight_grams' => ['required', 'integer', 'min:1', 'max:1000000'],
            'length_cm' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'width_cm' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'height_cm' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'carrier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:2000'],
        ]);

        $wasPacked = $package->length_cm && $package->width_cm && $package->height_cm;
        $trackingChanged = $package->tracking_number !== ($data['tracking_number'] ?? null)
            || $package->tracking_url !== ($data['tracking_url'] ?? null)
            || $package->carrier_name !== ($data['carrier_name'] ?? null);
        $package->update($data);

        $events = [];
        if (! $wasPacked) {
            $events[] = $package->commande->deliveryEvents()->create([
                'package_id' => $package->id,
                'stage' => 'packed',
                'actor_id' => auth()->id(),
                'actor_label' => 'Marketplace',
                'details' => 'Dimensions du colis réel enregistrées.',
                'occurred_at' => now(),
            ]);
        }

        if ($trackingChanged) {
            $events[] = $package->commande->deliveryEvents()->create([
                'package_id' => $package->id,
                'stage' => 'tracking_updated',
                'actor_id' => auth()->id(),
                'actor_label' => 'Marketplace',
                'details' => 'Informations de transport ou de suivi mises à jour.',
                'occurred_at' => now(),
            ]);
        }

        if ($events !== []) {
            $package->commande->utilisateur?->notify(
                new DeliveryMilestoneNotification($events[array_key_last($events)])
            );
        }

        return back()->with('success', 'Colisage et informations de suivi enregistrés.');
    }

    public function ajouterEvenementColis(Request $request, DeliveryPackage $package)
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in([
                'handed_to_carrier',
                'in_transit',
                'delivered',
                'incident',
                'returned',
            ])],
            'details' => ['required', 'string', 'max:2000'],
        ]);

        $priorStages = $package->events()->pluck('stage')->all();
        $valid = match ($data['stage']) {
            'handed_to_carrier' => $package->status === 'picked_up',
            'in_transit' => in_array('handed_to_carrier', $priorStages, true),
            'delivered' => in_array('in_transit', $priorStages, true)
                || in_array('handed_to_carrier', $priorStages, true),
            'returned' => in_array('delivered', $priorStages, true)
                || in_array('incident', $priorStages, true),
            'incident' => true,
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'stage' => 'Cette étape de suivi ne respecte pas l’ordre des événements du colis.',
            ]);
        }

        $event = DeliveryEvent::create([
            'commande_id' => $package->commande_id,
            'package_id' => $package->id,
            'stage' => $data['stage'],
            'actor_id' => auth()->id(),
            'actor_label' => 'Marketplace',
            'details' => $data['details'],
            'occurred_at' => now(),
        ]);

        $package->commande->utilisateur?->notify(new DeliveryMilestoneNotification($event));

        return back()->with('success', 'Étape de livraison enregistrée et client notifié.');
    }

    public function diviserColis(Request $request, DeliveryPackage $package)
    {
        $data = $request->validate([
            'ligne_commande_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($package, $data) {
            $source = DeliveryPackage::whereKey($package->id)
                ->lockForUpdate()
                ->firstOrFail();
            $line = DeliveryPackageLine::where('package_id', $source->id)
                ->where('ligne_commande_id', $data['ligne_commande_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $orderLine = $line->ligneCommande;

            if (
                ! in_array($source->status, ['waiting', 'preparing'], true) ||
                $data['quantity'] >= $line->quantity ||
                $orderLine->boutique_id !== $source->boutique_id
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Le colis doit être en préparation ou en attente et la quantité divisée doit laisser au moins une unité dans le colis initial.',
                ]);
            }

            $line->decrement('quantity', $data['quantity']);
            $newPackage = DeliveryPackage::create([
                'commande_id' => $source->commande_id,
                'boutique_id' => $source->boutique_id,
                'status' => $source->status,
            ]);
            DeliveryPackageLine::create([
                'package_id' => $newPackage->id,
                'ligne_commande_id' => $orderLine->id,
                'quantity' => $data['quantity'],
            ]);

            $this->recalculatePackageWeight($source);
            $source->update([
                'length_cm' => null,
                'width_cm' => null,
                'height_cm' => null,
            ]);
            $this->recalculatePackageWeight($newPackage);

            DeliveryEvent::create([
                'commande_id' => $source->commande_id,
                'package_id' => $newPackage->id,
                'stage' => 'package_split',
                'actor_id' => auth()->id(),
                'actor_label' => 'Marketplace',
                'details' => 'Colis divisé lors du colisage réel.',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('success', 'La ligne a été répartie dans un nouveau colis.');
    }

    public function recalculerDevisLivraison(
        Commande $commande,
        DeliveryQuoteService $deliveryQuoteService
    ) {
        $event = DB::transaction(function () use ($commande, $deliveryQuoteService) {
            $commande = Commande::whereKey($commande->id)
                ->lockForUpdate()
                ->with([
                    'deliveryDestination',
                    'adresseLivraison',
                    'lignes.produit',
                    'deliveryPackages',
                ])
                ->firstOrFail();

            if (
                $commande->statut_paiement !== 'en_attente' ||
                $commande->stripe_checkout_session_id ||
                $commande->stock_restitue
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Un devis ne peut être modifié après le lancement du paiement ou le paiement de la commande.',
                ]);
            }

            if (
                ! $commande->deliveryDestination ||
                ! $commande->adresseLivraison ||
                $commande->deliveryPackages->isEmpty() ||
                $commande->deliveryPackages->contains(fn ($package) => ! $package->weight_grams)
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Tous les colis doivent être pesés avant le recalcul.',
                ]);
            }

            $weightGrams = (int) $commande->deliveryPackages->sum('weight_grams');
            $fedexEnabled = DeliverySetting::query()
                ->where('key', 'fedex_enabled')
                ->value('value') === '1';
            $packagesAreDimensioned = $commande->deliveryPackages->every(
                fn ($package) => $package->length_cm && $package->width_cm && $package->height_cm
            );

            if ($fedexEnabled && ! $packagesAreDimensioned) {
                throw ValidationException::withMessages([
                    'livraison' => 'Tous les colis doivent avoir leurs dimensions réelles avant un devis transporteur.',
                ]);
            }

            $quote = $deliveryQuoteService->quote(
                $commande->deliveryDestination->code,
                $commande->adresseLivraison->ville,
                $commande->delivery_mode,
                $commande->lignes->map(fn ($line) => [
                    'produit' => $line->produit,
                    'quantite' => $line->quantite,
                    'prix_unitaire' => (float) $line->prix_unitaire,
                ]),
                $commande->id,
                $weightGrams,
                $commande->adresseLivraison->code_postal,
                $packagesAreDimensioned
                    ? $commande->deliveryPackages->map(fn ($package) => [
                        'weight_grams' => (int) $package->weight_grams,
                        'length_cm' => (float) $package->length_cm,
                        'width_cm' => (float) $package->width_cm,
                        'height_cm' => (float) $package->height_cm,
                    ])->all()
                    : null
            );
            $fee = round($quote['fee'], 2);

            $commande->update([
                'delivery_rate_id' => $quote['rate']->id,
                'delivery_fee' => $fee,
                'total' => round((float) $commande->items_subtotal + $fee, 2),
                'delivery_quote_status' => $quote['provider'] === 'manual'
                    ? 'confirmed_manual'
                    : 'confirmed_carrier',
                'delivery_estimate_min_days' => $quote['minimum_days'],
                'delivery_estimate_max_days' => $quote['maximum_days'],
                'delivery_quote_expires_at' => now()->addMinutes(60),
                'currency' => strtolower((string) config('services.stripe.currency', 'eur')),
                'fx_rate_to_eur' => $quote['fx']['rate_to_eur'],
                'fx_rate_at' => $quote['fx']['observed_at'],
                'fx_source' => $quote['fx']['source'],
                'delivery_provider' => $quote['provider'],
                'delivery_carrier_name' => $quote['carrier_name'],
                'delivery_service_code' => $quote['service_code'],
                'delivery_service_name' => $quote['service_name'],
                'delivery_provider_quote_id' => $quote['provider_quote_id'],
                'delivery_provider_amount' => $quote['provider_amount'],
                'delivery_provider_currency' => $quote['provider_currency'],
                'delivery_provider_fx_rate_to_eur' => $quote['provider_fx_rate_to_eur'],
                'delivery_provider_fx_at' => $quote['provider_fx_observed_at'],
                'delivery_estimate_at' => $quote['delivery_date'],
            ]);

            return DeliveryEvent::create([
                'commande_id' => $commande->id,
                'stage' => 'delivery_quote_recalculated',
                'actor_id' => auth()->id(),
                'actor_label' => 'Marketplace',
                'details' => 'Devis '.$quote['provider'].' recalculé après pesée/colisage réel : '
                    .number_format($fee, 2, ',', ' ').' '.strtoupper((string) config('services.stripe.currency', 'eur')).'.',
                'occurred_at' => now(),
            ]);
        });

        Commande::with('utilisateur')->find($commande->id)
            ?->utilisateur?->notify(new DeliveryMilestoneNotification($event));

        return back()->with('success', 'Devis recalculé; le client doit vérifier le nouveau total avant de payer.');
    }

    private function recalculatePackageWeight(DeliveryPackage $package): void
    {
        $weight = DeliveryPackageLine::where('package_id', $package->id)
            ->with('ligneCommande.produit')
            ->get()
            ->sum(fn ($packageLine) => (int) $packageLine->ligneCommande->produit->weight_grams
                * $packageLine->quantity);

        $package->update(['weight_grams' => $weight]);
    }

    // Modifier le statut d'une commande
    public function updateStatut(Request $request, Commande $commande)
    {
        $request->validate([
            'statut' => [
                'required',
                Rule::in([
                    'en_attente',
                    'confirmee',
                    'en_preparation',
                    'expediee',
                    'livree',
                    'annulee',
                ]),
            ],
        ]);

        // Vérifier si le statut change réellement
        $ancienStatut = $commande->statut;
        $nouveauStatut = $request->statut;

        $commande->update([
            'statut' => $nouveauStatut,
            'preparation_started_at' => $nouveauStatut === 'en_preparation'
                ? ($commande->preparation_started_at ?? now())
                : $commande->preparation_started_at,
            'shipped_at' => $nouveauStatut === 'expediee'
                ? ($commande->shipped_at ?? now())
                : $commande->shipped_at,
        ]);

        // Notifier le client uniquement si le statut a changé
        if ($ancienStatut !== $nouveauStatut) {
            $commande->utilisateur->notify(
                new StatutCommandeModifie($commande)
            );
        }

        return redirect()
            ->route('admin.commandes.show', $commande)
            ->with('success', 'Le statut de la commande a été modifié avec succès.');
    }
}
