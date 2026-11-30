<?php

namespace App\Services;

use App\Models\PaiementBoutique;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;
use Throwable;

class TransfertStripeService
{
    public function transferer(
        PaiementBoutique $paiement,
        string $paymentIntentId
    ): string {
        $verrou = Cache::lock(
            'transfert-paiement-boutique-' . $paiement->id,
            120
        );

        if (!$verrou->get()) {
            throw new \RuntimeException(
                'Un transfert est déjà en cours pour cette boutique.'
            );
        }

        try {
            $paiement->refresh();
            $paiement->load(['commande', 'boutique']);

            $commande = $paiement->commande;
            $boutique = $paiement->boutique;

            if (!$commande || !$boutique) {
                throw new \RuntimeException(
                    'Commande ou boutique introuvable.'
                );
            }

            // Ne jamais transférer deux fois.
            if (!empty($paiement->stripe_transfer_id)) {
                return $paiement->stripe_transfer_id;
            }

            if ($commande->statut_paiement !== 'paye') {
                throw new \RuntimeException(
                    'La commande doit être payée.'
                );
            }

            if (!$commande->livraison_confirmee) {
                throw new \RuntimeException(
                    'La livraison doit être confirmée avant le transfert.'
                );
            }

            if (
                empty($commande->stripe_payment_intent_id) ||
                $commande->stripe_payment_intent_id !== $paymentIntentId
            ) {
                throw new \RuntimeException(
                    'Le paiement Stripe ne correspond pas à cette commande.'
                );
            }

            if ($paiement->statut_paiement !== 'paye') {
                throw new \RuntimeException(
                    'Le paiement de la boutique doit être confirmé.'
                );
            }

            if (empty($boutique->stripe_account_id)) {
                throw new \RuntimeException(
                    'La boutique ne possède pas de compte Stripe connecté.'
                );
            }

            $montantNetCentimes = (int) round(
                (float) $paiement->montant_net * 100
            );

            if ($montantNetCentimes <= 0) {
                throw new \RuntimeException(
                    'Le montant net du transfert est invalide.'
                );
            }

            $secret = config('services.stripe.secret');

            if (empty($secret)) {
                throw new \RuntimeException(
                    'Stripe n’est pas configuré.'
                );
            }

            $devise = strtolower(
                config('services.stripe.currency', 'eur')
            );

            $stripe = new StripeClient($secret);

            // Vérifier le compte Stripe de la boutique.
            $compte = $stripe->accounts->retrieve(
                $boutique->stripe_account_id,
                []
            );

            if (
                ($compte->capabilities->transfers ?? null) !== 'active'
            ) {
                throw new \RuntimeException(
                    'Les transferts ne sont pas activés pour cette boutique.'
                );
            }

            // Vérifier le paiement du client.
            $intent = $stripe->paymentIntents->retrieve(
                $paymentIntentId,
                ['expand' => ['latest_charge']]
            );

            if ($intent->status !== 'succeeded') {
                throw new \RuntimeException(
                    'Le paiement Stripe n’est pas confirmé.'
                );
            }

            $montantCommande = (int) round(
                (float) $commande->total * 100
            );

            if (
                (int) $intent->amount !== $montantCommande ||
                strtolower($intent->currency) !== $devise
            ) {
                throw new \RuntimeException(
                    'Le montant ou la devise ne correspond pas à la commande.'
                );
            }

            $charge = $intent->latest_charge;

            $chargeId = is_string($charge)
                ? $charge
                : ($charge->id ?? null);

            if (empty($chargeId)) {
                throw new \RuntimeException(
                    'Transaction Stripe introuvable.'
                );
            }

            // Enregistrer la tentative avant l'appel à Stripe.
            $paiement->update([
                'stripe_transfer_status' => 'en_cours',
                'stripe_transfer_error' => null,
            ]);

            try {
                $transfert = $stripe->transfers->create(
                    [
                        'amount' => $montantNetCentimes,
                        'currency' => $devise,
                        'destination' => $boutique->stripe_account_id,
                        'source_transaction' => $chargeId,
                        'transfer_group' => 'COMMANDE_' . $commande->id,
                        'metadata' => [
                            'commande_id' => (string) $commande->id,
                            'paiement_boutique_id' => (string) $paiement->id,
                            'boutique_id' => (string) $boutique->id,
                            'commission_plateforme' =>
                                (string) $paiement->commission_plateforme,
                            'livraison_confirmee_par' =>
                                (string) $commande->livraison_confirmee_par,
                        ],
                    ],
                    [
                        'idempotency_key' =>
                            'transfert-paiement-boutique-' . $paiement->id,
                    ]
                );

                $paiement->update([
                    'stripe_transfer_id' => $transfert->id,
                    'stripe_transfer_status' => 'transfere',
                    'stripe_transfer_error' => null,
                    'statut_paiement' => 'transfere',
                ]);

                Log::info(
                    'Transfert Stripe effectué après confirmation de livraison.',
                    [
                        'paiement_boutique_id' => $paiement->id,
                        'commande_id' => $commande->id,
                        'transfert_id' => $transfert->id,
                        'montant_centimes' => $montantNetCentimes,
                    ]
                );

                return $transfert->id;

            } catch (Throwable $e) {
                $paiement->update([
                    'stripe_transfer_status' => 'erreur',
                    'stripe_transfer_error' => mb_substr(
                        $e->getMessage(),
                        0,
                        5000
                    ),
                ]);

                throw $e;
            }

        } finally {
            $verrou->release();
        }
    }
}
