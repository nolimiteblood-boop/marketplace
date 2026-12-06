<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Services\TransfertStripeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LivraisonController extends Controller
{
    public function confirmerClient(
        Commande $commande,
        TransfertStripeService $transfertService
    ): RedirectResponse {
        abort_unless(
            (int) $commande->user_id === (int) auth()->id(),
            403
        );

        return $this->confirmer($commande, 'client', $transfertService);
    }

    public function confirmerAdmin(
        Commande $commande,
        TransfertStripeService $transfertService
    ): RedirectResponse {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        return $this->confirmer($commande, 'admin', $transfertService);
    }

    public function confirmerClientInvite(
        Request $request,
        string $token,
        TransfertStripeService $transfertService
    ): RedirectResponse {
        $tokenHash = hash('sha256', $token);
        $commande = Commande::query()
            ->where('tracking_token_hash', $tokenHash)
            ->firstOrFail();

        abort_unless(
            hash_equals((string) $commande->tracking_token_hash, $tokenHash),
            404
        );

        return $this->confirmer($commande, 'client', $transfertService);
    }

    private function confirmer(
        Commande $commande,
        string $acteur,
        TransfertStripeService $transfertService
    ): RedirectResponse {
        try {
            DB::transaction(function () use ($commande, $acteur) {
                $commandeVerrouillee = Commande::whereKey($commande->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($commandeVerrouillee->statut_paiement !== 'paye') {
                    throw new \RuntimeException(
                        'Cette commande doit être payée avant de confirmer la livraison.'
                    );
                }

                if (! $commandeVerrouillee->livraison_confirmee) {
                    $commandeVerrouillee->update([
                        'livraison_confirmee' => true,
                        'livraison_confirmee_par' => $acteur,
                        'livraison_confirmee_le' => now(),
                    ]);
                }
            });

            $commande->refresh();

            if (! $commande->livraison_confirmee) {
                throw new \RuntimeException(
                    'La livraison n’a pas pu être confirmée.'
                );
            }

            if (empty($commande->stripe_payment_intent_id)) {
                throw new \RuntimeException(
                    'Identifiant du paiement Stripe introuvable.'
                );
            }

            $paiements = $commande->paiementsBoutiques()
                ->with('boutique')
                ->get();

            if ($paiements->isEmpty()) {
                throw new \RuntimeException(
                    'Aucun paiement boutique trouvé pour cette commande.'
                );
            }

            $transfertsTraites = 0;

            foreach ($paiements as $paiement) {
                if ($paiement->statut_paiement === 'transfere') {
                    continue;
                }

                $transfertService->transferer(
                    $paiement,
                    $commande->stripe_payment_intent_id
                );

                $transfertsTraites++;
            }

            Log::info('Traitement des transferts après confirmation de livraison.', [
                'commande_id' => $commande->id,
                'confirme_par' => $commande->livraison_confirmee_par,
                'transferts_traites' => $transfertsTraites,
            ]);

            return back()->with(
                'success',
                $transfertsTraites > 0
                    ? 'Livraison confirmée. Les transferts restants ont été traités.'
                    : 'Livraison déjà confirmée. Aucun transfert restant à effectuer.'
            );

        } catch (Throwable $e) {
            Log::error('Erreur lors du traitement de la livraison.', [
                'commande_id' => $commande->id,
                'erreur' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Une erreur est survenue. Consulte les journaux avant de réessayer.'
            );
        }
    }
}
