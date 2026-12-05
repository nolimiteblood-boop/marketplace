<?php

namespace App\Http\Controllers;

use App\Models\AdresseLivraison;
use App\Models\Commande;
use App\Models\DeliveryDestination;
use App\Models\DeliveryEvent;
use App\Models\DeliveryPackage;
use App\Models\DeliveryPackageLine;
use App\Models\LigneCommande;
use App\Models\Produit;
use App\Services\CommissionService;
use App\Services\DeliveryQuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommandeController extends Controller
{
    /**
     * Afficher le formulaire de commande.
     */
    public function create()
    {
        $panier = session()->get('panier', []);

        if (empty($panier)) {
            return redirect()
                ->route('panier.index')
                ->with('error', 'Ton panier est vide.');
        }

        $destinations = DeliveryDestination::query()
            ->where('active', true)
            ->whereHas('rates', fn ($query) => $query->where('active', true))
            ->orderBy('region')
            ->orderBy('name')
            ->get();

        return view('commandes.create', compact('destinations'));
    }

    public function quote(Request $request, DeliveryQuoteService $deliveryQuoteService)
    {
        $data = $request->validate([
            'destination_code' => 'required|string|max:8',
            'delivery_mode' => 'required|in:normal,express',
            'ville' => 'required|string|max:100',
            'code_postal' => 'required|string|max:20',
        ]);

        $panier = session()->get('panier', []);
        if (empty($panier)) {
            throw ValidationException::withMessages([
                'panier' => 'Ton panier est vide.',
            ]);
        }

        $products = Produit::whereIn('id', array_keys($panier))
            ->where('actif', true)
            ->get()
            ->keyBy('id');
        $items = [];
        $subtotal = 0;

        foreach ($panier as $id => $article) {
            $product = $products->get($id);
            $quantity = (int) ($article['quantite'] ?? 0);

            if (! $product || $quantity < 1 || $quantity > $product->stock) {
                throw ValidationException::withMessages([
                    'panier' => 'Un produit ou une quantité de ton panier n’est plus disponible.',
                ]);
            }

            $items[] = ['produit' => $product, 'quantite' => $quantity];
            $subtotal += (float) $product->prix * $quantity;
        }

        $quote = $deliveryQuoteService->quote(
            $data['destination_code'],
            $data['ville'],
            $data['delivery_mode'],
            $items,
            null,
            null,
            $data['code_postal']
        );
        $subtotalCentimes = (int) round($subtotal * 100);
        $feeCentimes = (int) round($quote['fee'] * 100);
        session()->put('delivery_quote', [
            'basket_signature' => $this->basketSignature(
                $data['destination_code'],
                $data['delivery_mode'],
                $data['ville'],
                $items,
                $data['code_postal']
            ),
            'destination_code' => strtoupper($data['destination_code']),
            'mode' => $data['delivery_mode'],
            'commune' => mb_strtolower(trim($data['ville'])),
            'postal_code' => mb_strtolower(trim($data['code_postal'])),
            'rate_id' => $quote['rate']->id,
            'fee_centimes' => $feeCentimes,
            'subtotal_centimes' => $subtotalCentimes,
            'provider' => $quote['provider'],
            'service_code' => $quote['service_code'],
            'provider_quote_id' => $quote['provider_quote_id'],
            'fx' => $quote['fx'],
            'provider_fx' => $quote['provider_fx_rate_to_eur'] ? [
                'rate_to_eur' => $quote['provider_fx_rate_to_eur'],
                'observed_at' => $quote['provider_fx_observed_at'],
            ] : null,
            'carrier_amount' => $quote['provider_amount'],
            'carrier_currency' => $quote['provider_currency'],
            'minimum_days' => $quote['minimum_days'],
            'maximum_days' => $quote['maximum_days'],
            'service_name' => $quote['service_name'],
            'carrier_name' => $quote['carrier_name'],
            'delivery_date' => $quote['delivery_date'],
            'expires_at' => now()->addMinutes(60)->timestamp,
        ]);

        return response()->json([
            'status' => 'quoted',
            'mode' => $data['delivery_mode'],
            'items_subtotal' => round($subtotal, 2),
            'delivery_fee' => $quote['fee'],
            'total' => round($subtotal + $quote['fee'], 2),
            'currency' => strtoupper((string) config('services.stripe.currency', 'eur')),
            'manual_rate' => $quote['provider'] === 'manual',
            'provider' => $quote['provider'],
            'carrier' => $quote['carrier_name'],
            'service' => $quote['service_name'] ?? $quote['rate']->label,
            'minimum_days' => $quote['minimum_days'],
            'maximum_days' => $quote['maximum_days'],
            'delivery_date' => $quote['delivery_date'],
        ]);
    }

    /**
     * Enregistrer la commande et réserver le stock.
     */
    public function store(
        Request $request,
        CommissionService $commissionService,
        DeliveryQuoteService $deliveryQuoteService
    ) {
        $donnees = $request->validate([
            'nom_complet' => 'required|string|max:255',
            'telephone' => 'required|string|max:30',
            'adresse' => 'required|string|max:255',
            'code_postal' => 'required|string|max:20',
            'ville' => 'required|string|max:100',
            'destination_code' => 'required|string|max:8',
            'delivery_mode' => 'required|in:normal,express',
        ]);

        $panier = session()->get('panier', []);

        if (empty($panier)) {
            return redirect()
                ->route('panier.index')
                ->with('error', 'Ton panier est vide.');
        }

        $devisEnSession = session()->get('delivery_quote');
        if (
            ! $devisEnSession ||
            (int) ($devisEnSession['expires_at'] ?? 0) < now()->timestamp
        ) {
            throw ValidationException::withMessages([
                'livraison' => 'Calcule ou actualise le devis de livraison avant de confirmer la commande.',
            ]);
        }

        $commande = DB::transaction(function () use (
            $donnees,
            $panier,
            $commissionService,
            $deliveryQuoteService,
            $devisEnSession
        ) {
            $totalCentimes = 0;
            $produits = [];

            // Vérifier les produits et préparer les montants.
            foreach ($panier as $id => $article) {
                $produit = Produit::whereKey($id)->lockForUpdate()->first();

                if (! $produit || ! $produit->actif) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit de ton panier n’est plus disponible.',
                    ]);
                }

                $quantite = (int) ($article['quantite'] ?? 0);

                if ($quantite < 1) {
                    throw ValidationException::withMessages([
                        'panier' => 'Une quantité de produit est invalide.',
                    ]);
                }

                if (! $produit->boutique_id) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit ne possède pas de boutique valide.',
                    ]);
                }

                $prixCentimes = (int) round(
                    (float) $produit->prix * 100
                );

                if ($prixCentimes <= 0) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit possède un prix invalide.',
                    ]);
                }

                $totalCentimes += $prixCentimes * $quantite;

                $produits[] = [
                    'produit' => $produit,
                    'quantite' => $quantite,
                    'prix' => $prixCentimes / 100,
                ];
            }

            if ($totalCentimes <= 0) {
                throw ValidationException::withMessages([
                    'panier' => 'Le montant de la commande est invalide.',
                ]);
            }

            $deliveryQuote = $deliveryQuoteService->quote(
                $donnees['destination_code'],
                $donnees['ville'],
                $donnees['delivery_mode'],
                $produits,
                null,
                null,
                $donnees['code_postal']
            );
            $itemsSubtotal = $totalCentimes / 100;
            $deliveryFeeCentimes = (int) round($deliveryQuote['fee'] * 100);
            $basketSignature = $this->basketSignature(
                $donnees['destination_code'],
                $donnees['delivery_mode'],
                $donnees['ville'],
                $produits,
                $donnees['code_postal']
            );

            if (
                $devisEnSession['basket_signature'] !== $basketSignature ||
                $devisEnSession['destination_code'] !== strtoupper($donnees['destination_code']) ||
                $devisEnSession['mode'] !== $donnees['delivery_mode'] ||
                $devisEnSession['commune'] !== mb_strtolower(trim($donnees['ville'])) ||
                $devisEnSession['postal_code'] !== mb_strtolower(trim($donnees['code_postal'])) ||
                $devisEnSession['rate_id'] !== $deliveryQuote['rate']->id ||
                $devisEnSession['fee_centimes'] !== $deliveryFeeCentimes ||
                $devisEnSession['subtotal_centimes'] !== $totalCentimes ||
                $devisEnSession['provider'] !== $deliveryQuote['provider'] ||
                $devisEnSession['service_code'] !== $deliveryQuote['service_code'] ||
                ($devisEnSession['fx']['currency'] ?? null) !== $deliveryQuote['fx']['currency'] ||
                ($devisEnSession['fx']['rate_to_eur'] ?? null) !== $deliveryQuote['fx']['rate_to_eur'] ||
                ($devisEnSession['fx']['source'] ?? null) !== $deliveryQuote['fx']['source'] ||
                $devisEnSession['carrier_amount'] !== $deliveryQuote['provider_amount'] ||
                $devisEnSession['carrier_currency'] !== $deliveryQuote['provider_currency'] ||
                $devisEnSession['minimum_days'] !== $deliveryQuote['minimum_days'] ||
                $devisEnSession['maximum_days'] !== $deliveryQuote['maximum_days'] ||
                $devisEnSession['service_name'] !== $deliveryQuote['service_name'] ||
                $devisEnSession['carrier_name'] !== $deliveryQuote['carrier_name'] ||
                $devisEnSession['delivery_date'] !== $deliveryQuote['delivery_date'] ||
                ($devisEnSession['provider_fx']['rate_to_eur'] ?? null) !== $deliveryQuote['provider_fx_rate_to_eur']
            ) {
                throw ValidationException::withMessages([
                    'livraison' => 'Le tarif, le panier ou les conditions ont changé. Recalcule le devis avant de confirmer.',
                ]);
            }

            $payableTotalCentimes = $totalCentimes + $deliveryFeeCentimes;

            // Créer la commande.
            $commande = Commande::create([
                'numero' => 'CMD-'.strtoupper(Str::random(10)),
                'user_id' => auth()->id(),
                'total' => $payableTotalCentimes / 100,
                'items_subtotal' => $itemsSubtotal,
                'delivery_fee' => $deliveryFeeCentimes / 100,
                'delivery_mode' => $donnees['delivery_mode'],
                'delivery_destination_id' => $deliveryQuote['destination']->id,
                'delivery_rate_id' => $deliveryQuote['rate']->id,
                'delivery_quote_status' => $deliveryQuote['provider'] === 'manual'
                    ? 'confirmed_manual'
                    : 'confirmed_carrier',
                'delivery_estimate_min_days' => $deliveryQuote['minimum_days'],
                'delivery_estimate_max_days' => $deliveryQuote['maximum_days'],
                'currency' => strtolower((string) config('services.stripe.currency', 'eur')),
                'fx_rate_to_eur' => $deliveryQuote['fx']['rate_to_eur'],
                'fx_rate_at' => $deliveryQuote['fx']['observed_at'],
                'fx_source' => $deliveryQuote['fx']['source'],
                'delivery_provider' => $deliveryQuote['provider'],
                'delivery_carrier_name' => $deliveryQuote['carrier_name'],
                'delivery_service_code' => $deliveryQuote['service_code'],
                'delivery_service_name' => $deliveryQuote['service_name'],
                'delivery_provider_quote_id' => $deliveryQuote['provider_quote_id'],
                'delivery_provider_amount' => $deliveryQuote['provider_amount'],
                'delivery_provider_currency' => $deliveryQuote['provider_currency'],
                'delivery_provider_fx_rate_to_eur' => $deliveryQuote['provider_fx_rate_to_eur'],
                'delivery_provider_fx_at' => $deliveryQuote['provider_fx_observed_at'],
                'delivery_estimate_at' => $deliveryQuote['delivery_date'],
                'delivery_quote_expires_at' => Carbon::createFromTimestamp(
                    (int) $devisEnSession['expires_at']
                ),
                'statut' => 'en_attente',
                'statut_paiement' => 'en_attente',
                'commission_plateforme' => 0,
                'montant_commercants' => 0,
                'payment_expires_at' => now()->addMinutes(60),
                'stock_restitue' => false,
            ]);

            // Enregistrer l'adresse de livraison.
            AdresseLivraison::create([
                'commande_id' => $commande->id,
                'nom_complet' => $donnees['nom_complet'],
                'telephone' => $donnees['telephone'],
                'adresse' => $donnees['adresse'],
                'code_postal' => $donnees['code_postal'],
                'ville' => $donnees['ville'],
                'pays' => $deliveryQuote['destination']->name,
            ]);

            // Créer les lignes et réserver le stock.
            $lignes = [];
            foreach ($produits as $article) {
                $produit = $article['produit'];

                $stockModifie = Produit::whereKey($produit->id)
                    ->where('actif', true)
                    ->where('stock', '>=', $article['quantite'])
                    ->decrement('stock', $article['quantite']);

                if ($stockModifie === 0) {
                    throw ValidationException::withMessages([
                        'panier' => 'Le stock est insuffisant pour le produit : '
                            .$produit->nom,
                    ]);
                }

                $lignes[] = LigneCommande::create([
                    'commande_id' => $commande->id,
                    'produit_id' => $produit->id,
                    'boutique_id' => $produit->boutique_id,
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $article['prix'],
                ]);
            }

            $lignes = LigneCommande::with('produit')
                ->whereIn('id', collect($lignes)->pluck('id'))
                ->get();

            foreach ($lignes->groupBy('boutique_id') as $boutiqueId => $boutiqueLines) {
                $weightGrams = $boutiqueLines->sum(
                    fn (LigneCommande $line) => (int) $line->produit->weight_grams * $line->quantite
                );
                $package = DeliveryPackage::create([
                    'commande_id' => $commande->id,
                    'boutique_id' => $boutiqueId,
                    'weight_grams' => $weightGrams,
                    'status' => 'waiting',
                ]);

                foreach ($boutiqueLines as $line) {
                    DeliveryPackageLine::create([
                        'package_id' => $package->id,
                        'ligne_commande_id' => $line->id,
                        'quantity' => $line->quantite,
                    ]);
                }

                DeliveryEvent::create([
                    'commande_id' => $commande->id,
                    'package_id' => $package->id,
                    'stage' => 'preparation_pending',
                    'actor_id' => auth()->id(),
                    'actor_label' => 'Marketplace',
                    'details' => 'Colis initial créé pour la boutique; dimensions réelles à confirmer au colisage.',
                    'occurred_at' => now(),
                ]);
            }

            DeliveryEvent::create([
                'commande_id' => $commande->id,
                'stage' => 'order_received',
                'actor_id' => auth()->id(),
                'actor_label' => 'Client',
                'details' => 'Commande reçue; devis de livraison manuel verrouillé jusqu’à expiration.',
                'occurred_at' => now(),
            ]);

            // Calculer les commissions par boutique.
            $commissionService->enregistrerPaiementsBoutiques(
                $commande
            );

            // Mettre à jour les montants de la commande.
            $commande->load('paiementsBoutiques');

            $commande->update([
                'commission_plateforme' => $commande->paiementsBoutiques->sum(
                    'commission_plateforme'
                ),

                'montant_commercants' => $commande->paiementsBoutiques->sum(
                    'montant_net'
                ),
            ]);

            return $commande;
        });

        /*
         * Après un achat direct :
         * restaurer le panier qui existait avant l'achat.
         */
        if (session()->get('achat_direct', false)) {
            $ancienPanier = session()->get(
                'panier_avant_achat_direct',
                []
            );

            session()->put('panier', $ancienPanier);

            session()->forget([
                'achat_direct',
                'panier_avant_achat_direct',
            ]);
        } else {
            // Achat classique : vider le panier.
            session()->forget('panier');
        }
        session()->forget('delivery_quote');

        // Rediriger vers le paiement.
        return redirect()
            ->route('paiements.create', $commande)
            ->with(
                'success',
                'Ta commande est enregistrée. Tu peux maintenant procéder au paiement.'
            );
    }

    /**
     * Afficher les commandes du client connecté.
     */
    public function index()
    {
        $commandes = Commande::where('user_id', auth()->id())
            ->with(['lignes', 'adresseLivraison'])
            ->latest()
            ->paginate(10);

        return view('commandes.index', compact('commandes'));
    }

    /**
     * Afficher le détail d'une commande.
     */
    public function show(Commande $commande)
    {
        abort_unless(
            (int) $commande->user_id === (int) auth()->id(),
            403
        );

        $commande->load([
            'lignes.produit',
            'lignes.boutique',
            'adresseLivraison',
            'paiementsBoutiques',
            'deliveryDestination',
            'deliveryRate',
            'deliveryPackages.boutique',
            'deliveryPackages.lignes.ligneCommande.produit',
            'deliveryEvents',
        ]);

        return view('commandes.show', compact('commande'));
    }

    private function basketSignature(
        string $destinationCode,
        string $mode,
        string $commune,
        iterable $items,
        string $postalCode
    ): string {
        $lines = collect($items)
            ->map(function ($item) {
                $product = $item['produit'];

                return [
                    'product_id' => (int) $product->id,
                    'quantity' => (int) $item['quantite'],
                    'unit_price_cents' => (int) round(
                        (float) ($item['prix_unitaire'] ?? $item['prix'] ?? $product->prix) * 100
                    ),
                    'weight_grams' => (int) $product->weight_grams,
                    'dimensions_cm' => [
                        (float) $product->length_cm,
                        (float) $product->width_cm,
                        (float) $product->height_cm,
                    ],
                    'express_enabled' => (bool) $product->express_enabled,
                    'preparation_delay' => $product->preparation_delay,
                    'preparation_hours' => $product->preparation_hours,
                ];
            })
            ->sortBy('product_id')
            ->values()
            ->all();

        return hash('sha256', json_encode([
            auth()->id(),
            strtoupper($destinationCode),
            $mode,
            mb_strtolower(trim($commune)),
            mb_strtolower(trim($postalCode)),
            $lines,
        ], JSON_THROW_ON_ERROR));
    }
}
