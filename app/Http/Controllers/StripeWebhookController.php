<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Notifications\CommandeEnregistree;
use App\Notifications\NouvelleCommandeCommercant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        if (!$secret || !$signature) {
            return response('Configuration webhook invalide.', 400);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $secret
            );
        } catch (UnexpectedValueException | SignatureVerificationException $e) {
            Log::warning('Webhook Stripe rejeté : ' . $e->getMessage());

            return response('Signature invalide.', 400);
        }

        if (!in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
        ], true)) {
            return response('Événement ignoré.', 200);
        }

        $session = $event->data->object;

        if (($session->payment_status ?? null) !== 'paid') {
            return response('Paiement non confirmé.', 200);
        }

        $commandeId = $session->metadata->commande_id ?? null;

        if (!$commandeId) {
            return response('Identifiant de commande manquant.', 400);
        }

        $paymentIntent = $session->payment_intent ?? null;

        if (is_object($paymentIntent)) {
            $paymentIntent = $paymentIntent->id ?? null;
        }

        if (!$paymentIntent) {
            Log::error('Payment Intent absent du paiement Stripe.');

            return response('Paiement incomplet.', 500);
        }

        try {
            $resultat = DB::transaction(function () use (
                $commandeId,
                $session,
                $paymentIntent
            ) {
                $commande = Commande::with([
                    'utilisateur',
                    'paiementsBoutiques.boutique.utilisateur',
                ])->find($commandeId);

                if (!$commande) {
                    throw new \RuntimeException('Commande introuvable.');
                }

                if (
                    $commande->stripe_checkout_session_id !== $session->id
                ) {
                    throw new \RuntimeException(
                        'Session Stripe incorrecte.'
                    );
                }

                $montantAttendu = (int) round(
                    (float) $commande->total * 100
                );

                if ((int) $session->amount_total !== $montantAttendu) {
                    throw new \RuntimeException(
                        'Montant Stripe incorrect.'
                    );
                }

                if (
                    strtolower($session->currency) !==
                    strtolower(config('services.stripe.currency', 'eur'))
                ) {
                    throw new \RuntimeException('Devise incorrecte.');
                }

                if ($commande->statut_paiement === 'paye') {
                    return 'deja_paye';
                }

                // Une seule opération peut gagner entre expiration et paiement.
                $modifications = Commande::whereKey($commande->id)
                    ->where('statut_paiement', 'en_attente')
                    ->where('stock_restitue', false)
                    ->update([
                        'statut_paiement' => 'paye',
                        'stripe_payment_intent_id' => $paymentIntent,
                    ]);

                if ($modifications === 0) {
                    return 'remboursement_requis';
                }

                $commande->refresh();

                $commande->paiementsBoutiques()->update([
                    'statut_paiement' => 'paye',
                ]);

                // Notification du client après confirmation du paiement.
                if ($commande->utilisateur) {
                    $commande->utilisateur->notify(
                        new CommandeEnregistree($commande)
                    );
                }

                // Notification de chaque commerçant concerné.
                foreach ($commande->paiementsBoutiques as $paiement) {
                    $boutique = $paiement->boutique;

                    if (!$boutique || !$boutique->utilisateur) {
                        continue;
                    }

                    $boutique->utilisateur->notify(
                        new NouvelleCommandeCommercant(
                            $commande,
                            $boutique,
                            (float) $paiement->montant_brut
                        )
                    );
                }

                return 'paye';
            });

            // Si la commande a expiré, rembourser au lieu de la transmettre.
            if ($resultat === 'remboursement_requis') {
                $stripe = new StripeClient(
                    config('services.stripe.secret')
                );

                $stripe->refunds->create(
                    [
                        'payment_intent' => $paymentIntent,
                        'reason' => 'requested_by_customer',
                        'metadata' => [
                            'commande_id' => (string) $commandeId,
                            'motif' => 'Commande expiree ou stock restitue',
                        ],
                    ],
                    [
                        'idempotency_key' => 'remboursement-commande-'
                            . $commandeId . '-' . $session->id,
                    ]
                );

                Log::warning(
                    'Remboursement Stripe demandé pour une commande expirée.',
                    ['commande_id' => $commandeId]
                );
            }

        } catch (\Throwable $e) {
            Log::error(
                'Erreur webhook Stripe : ' . $e->getMessage()
            );

            return response('Erreur de traitement.', 500);
        }

        return response('Webhook traité.', 200);
    }
}
