<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class PaiementController extends Controller
{
    /**
     * Afficher la page de paiement.
     */
    public function create(Commande $commande)
    {
        abort_unless(
            (int) $commande->user_id === (int) auth()->id(),
            403
        );

        if ($commande->statut_paiement === 'paye') {
            return redirect()
                ->route('commandes.show', $commande)
                ->with('success', 'Cette commande est déjà payée.');
        }

        if (
            $commande->statut_paiement !== 'en_attente' ||
            $commande->stock_restitue ||
            !$commande->payment_expires_at ||
            $commande->payment_expires_at->isPast()
        ) {
            return redirect()
                ->route('commandes.show', $commande)
                ->with('error', 'Cette commande ne peut plus être payée.');
        }

        $commande->load('lignes.produit');

        return view('paiements.create', compact('commande'));
    }

    /**
     * Créer ou retrouver la session de paiement Stripe.
     */
    public function checkout(Commande $commande)
    {
        abort_unless(
            (int) $commande->user_id === (int) auth()->id(),
            403
        );

        $verrou = Cache::lock(
            'paiement-commande-' . $commande->id,
            120
        );

        if (!$verrou->get()) {
            return redirect()
                ->route('paiements.create', $commande)
                ->with(
                    'error',
                    'Un paiement est déjà en cours de préparation. Réessaie dans quelques instants.'
                );
        }

        try {
            $commande->refresh();

            if (
                $commande->statut_paiement !== 'en_attente' ||
                $commande->stock_restitue ||
                !$commande->payment_expires_at ||
                $commande->payment_expires_at->isPast()
            ) {
                return redirect()
                    ->route('commandes.show', $commande)
                    ->with('error', 'Cette commande ne peut plus être payée.');
            }

            $secret = config('services.stripe.secret');

            if (empty($secret)) {
                return redirect()
                    ->route('paiements.create', $commande)
                    ->with('error', 'Stripe n’est pas encore configuré.');
            }

            $stripe = new StripeClient($secret);

            // Réutiliser une session Stripe existante.
            if ($commande->stripe_checkout_session_id) {
                $ancienneSession = $stripe->checkout->sessions->retrieve(
                    $commande->stripe_checkout_session_id
                );

                if ($ancienneSession->status === 'open') {
                    if (empty($ancienneSession->url)) {
                        return redirect()
                            ->route('paiements.create', $commande)
                            ->with('error', 'Session Stripe indisponible.');
                    }

                    return redirect()->away($ancienneSession->url);
                }

                if ($ancienneSession->status === 'complete') {
                    return redirect()
                        ->route('commandes.show', $commande)
                        ->with(
                            'info',
                            'Ton paiement est en cours de confirmation.'
                        );
                }

                return redirect()
                    ->route('commandes.show', $commande)
                    ->with(
                        'error',
                        'La session Stripe ne peut plus être utilisée.'
                    );
            }

            $commande->load('lignes.produit');

            if ($commande->lignes->isEmpty()) {
                return redirect()
                    ->route('commandes.show', $commande)
                    ->with(
                        'error',
                        'Cette commande ne contient aucun produit.'
                    );
            }

            $articles = [];
            $totalLignesCentimes = 0;

            foreach ($commande->lignes as $ligne) {
                $prixCentimes = (int) round(
                    (float) $ligne->prix_unitaire * 100
                );

                $quantite = (int) $ligne->quantite;

                if ($prixCentimes <= 0 || $quantite <= 0) {
                    return redirect()
                        ->route('commandes.show', $commande)
                        ->with('error', 'Prix ou quantité invalide.');
                }

                $totalLignesCentimes += $prixCentimes * $quantite;

                $articles[] = [
                    'price_data' => [
                        'currency' => config(
                            'services.stripe.currency',
                            'eur'
                        ),
                        'product_data' => [
                            'name' => $ligne->produit->nom
                                ?? 'Produit MA MARKETPLACE',
                        ],
                        'unit_amount' => $prixCentimes,
                    ],
                    'quantity' => $quantite,
                ];
            }

            $totalCommandeCentimes = (int) round(
                (float) $commande->total * 100
            );

            if ($totalLignesCentimes !== $totalCommandeCentimes) {
                Log::error('Écart de montant dans une commande.', [
                    'commande_id' => $commande->id,
                    'total_lignes' => $totalLignesCentimes,
                    'total_commande' => $totalCommandeCentimes,
                ]);

                return redirect()
                    ->route('commandes.show', $commande)
                    ->with(
                        'error',
                        'Le montant doit être vérifié avant paiement.'
                    );
            }

            /*
             * Utiliser la date d'expiration déjà enregistrée.
             * Stripe exige une expiration comprise entre 30 minutes
             * et 24 heures après la création de la session.
             */
            $expiration = $commande->payment_expires_at;

            if (
                $expiration->lessThan(now()->addMinutes(30)) ||
                $expiration->greaterThan(now()->addHours(24))
            ) {
                return redirect()
                    ->route('commandes.show', $commande)
                    ->with(
                        'error',
                        'La durée restante ne permet pas de créer une session Stripe.'
                    );
            }

            $session = $stripe->checkout->sessions->create(
                [
                    'mode' => 'payment',
                    'payment_method_types' => ['card'],
                    'line_items' => $articles,

                    'client_reference_id' => (string) $commande->id,

                    'customer_email' => auth()->user()->email,

                    'metadata' => [
                        'commande_id' => (string) $commande->id,
                        'numero_commande' => $commande->numero,
                    ],

                    'payment_intent_data' => [
                        'metadata' => [
                            'commande_id' => (string) $commande->id,
                            'numero_commande' => $commande->numero,
                        ],
                        'transfer_group' => 'COMMANDE_' . $commande->id,
                    ],

                    'success_url' => route(
                        'commandes.show',
                        $commande
                    ) . '?paiement=retour',

                    'cancel_url' => route(
                        'paiements.create',
                        $commande
                    ),

                    'expires_at' => $expiration->timestamp,
                ],
                [
                    'idempotency_key' => 'checkout-commande-'
                        . $commande->id . '-'
                        . $expiration->timestamp,
                ]
            );

            $commande->update([
                'stripe_checkout_session_id' => $session->id,
            ]);

            return redirect()->away($session->url);

        } catch (ApiErrorException $e) {
            Log::error('Erreur API Stripe : ' . $e->getMessage(), [
                'commande_id' => $commande->id,
            ]);

            return redirect()
                ->route('paiements.create', $commande)
                ->with(
                    'error',
                    'Impossible de préparer le paiement Stripe.'
                );

        } catch (\Throwable $e) {
            Log::error('Erreur paiement : ' . $e->getMessage(), [
                'commande_id' => $commande->id,
            ]);

            return redirect()
                ->route('paiements.create', $commande)
                ->with(
                    'error',
                    'Une erreur est survenue lors de la préparation du paiement.'
                );

        } finally {
            $verrou->release();
        }
    }
}
