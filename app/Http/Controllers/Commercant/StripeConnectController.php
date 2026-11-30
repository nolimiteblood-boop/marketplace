<?php

namespace App\Http\Controllers\Commercant;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class StripeConnectController extends Controller
{
    /**
     * Récupérer la boutique du commerçant connecté.
     */
    private function boutique()
    {
        $boutique = auth()->user()->boutique;

        abort_if(!$boutique, 403, 'Aucune boutique associée à ce compte.');

        return $boutique;
    }

    /**
     * Connexion à Stripe.
     */
    private function stripe(): StripeClient
    {
        $secret = config('services.stripe.secret');

        if (empty($secret)) {
            throw new \RuntimeException('Stripe n’est pas encore configuré.');
        }

        return new StripeClient($secret);
    }

    /**
     * Créer le compte Stripe Connect.
     */
    public function connect()
    {
        try {
            $boutique = $this->boutique();
            $stripe = $this->stripe();

            $pays = config('services.stripe.connect_country');

            if (empty($pays)) {
                return back()->with(
                    'error',
                    'Le pays légal de la plateforme doit être configuré avant de connecter Stripe.'
                );
            }

            if (empty($boutique->stripe_account_id)) {
                $compte = $stripe->accounts->create([
                    'type' => 'express',
                    'country' => $pays,
                    'email' => auth()->user()->email,
                    'capabilities' => [
                        'transfers' => [
                            'requested' => true,
                        ],
                    ],
                ]);

                $boutique->update([
                    'stripe_account_id' => $compte->id,
                    'stripe_account_status' => 'onboarding',
                ]);
            }

            return $this->creerLienInscription($boutique, $stripe);

        } catch (ApiErrorException $e) {
            Log::error('Erreur Stripe Connect : ' . $e->getMessage());

            return back()->with(
                'error',
                'Impossible de démarrer la connexion Stripe.'
            );

        } catch (\Throwable $e) {
            Log::error('Erreur connexion Stripe : ' . $e->getMessage());

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Renouveler le lien d'inscription.
     */
    public function refresh()
    {
        try {
            $boutique = $this->boutique();
            $stripe = $this->stripe();

            if (empty($boutique->stripe_account_id)) {
                return redirect()->route('commercant.stripe.connect');
            }

            return $this->creerLienInscription($boutique, $stripe);

        } catch (\Throwable $e) {
            Log::error('Erreur actualisation Stripe : ' . $e->getMessage());

            return redirect()->route('commercant.commandes.index')
                ->with('error', 'Impossible de renouveler le lien Stripe.');
        }
    }

    /**
     * Vérifier le compte après le retour de Stripe.
     */
    public function callback()
    {
        try {
            $boutique = $this->boutique();

            if (empty($boutique->stripe_account_id)) {
                return redirect()->route('commercant.commandes.index')
                    ->with('error', 'Aucun compte Stripe associé à cette boutique.');
            }

            $stripe = $this->stripe();

            $compte = $stripe->accounts->retrieve(
                $boutique->stripe_account_id,
                []
            );

            $boutique->update([
                'stripe_charges_enabled' => (bool) $compte->charges_enabled,
                'stripe_payouts_enabled' => (bool) $compte->payouts_enabled,
                'stripe_account_status' => (
                    $compte->details_submitted &&
                    $compte->payouts_enabled
                ) ? 'actif' : 'incomplet',
            ]);

            if (
                $compte->details_submitted &&
                $compte->payouts_enabled
            ) {
                return redirect()->route('commercant.commandes.index')
                    ->with('success', 'Ton compte Stripe est configuré.');
            }

            return redirect()->route('commercant.commandes.index')
                ->with('info', 'Ton inscription Stripe doit encore être terminée.');

        } catch (\Throwable $e) {
            Log::error('Erreur retour Stripe : ' . $e->getMessage());

            return redirect()->route('commercant.commandes.index')
                ->with('error', 'Impossible de vérifier ton compte Stripe.');
        }
    }

    /**
     * Créer le lien d'inscription Stripe Express.
     */
    private function creerLienInscription($boutique, StripeClient $stripe)
    {
        $lien = $stripe->accountLinks->create([
            'account' => $boutique->stripe_account_id,
            'refresh_url' => route('commercant.stripe.refresh'),
            'return_url' => route('commercant.stripe.return'),
            'type' => 'account_onboarding',
        ]);

        return redirect()->away($lien->url);
    }
}
