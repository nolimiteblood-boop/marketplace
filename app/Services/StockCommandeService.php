<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;

class StockCommandeService
{
    /**
     * Restitue le stock d'une commande expirée et non payée.
     */
    public function restituerSiExpiree(Commande $commande): bool
    {
        return DB::transaction(function () use ($commande) {

            $commande = Commande::with('lignes')
                ->whereKey($commande->id)
                ->lockForUpdate()
                ->first();

            if (!$commande) {
                return false;
            }

            if (
                $commande->statut_paiement !== 'en_attente' ||
                !$commande->payment_expires_at ||
                $commande->payment_expires_at->isFuture() ||
                $commande->stock_restitue
            ) {
                return false;
            }

            // Marquer la commande comme expirée avant de restituer le stock.
            $commande->update([
                'statut_paiement' => 'expire',
                'stock_restitue' => true,
            ]);

            foreach ($commande->lignes as $ligne) {
                Produit::whereKey($ligne->produit_id)
                    ->increment('stock', $ligne->quantite);
            }

            return true;
        });
    }
}
