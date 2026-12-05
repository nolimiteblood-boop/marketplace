<?php

namespace App\Services;

use App\Models\LigneCommande;
use App\Models\Produit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;

class BestSellingProducts
{
    /**
     * @return Collection<int, Produit>
     */
    public function get(int $limit = 12): Collection
    {
        if ($limit < 1) {
            return new Collection;
        }

        $paidSales = LigneCommande::query()
            ->join('commandes', 'commandes.id', '=', 'ligne_commandes.commande_id')
            ->where('commandes.statut_paiement', 'paye')
            ->where('commandes.statut', '!=', 'annulee')
            ->select('ligne_commandes.produit_id')
            ->selectRaw('SUM(ligne_commandes.quantite) as quantite_vendue')
            ->groupBy('ligne_commandes.produit_id');

        return Produit::query()
            ->joinSub($paidSales, 'paid_sales', function (JoinClause $join): void {
                $join->on('paid_sales.produit_id', '=', 'produits.id');
            })
            ->leftJoin('carousel_product_images as carousel_images', 'carousel_images.produit_id', '=', 'produits.id')
            ->where('produits.actif', true)
            ->select('produits.*')
            ->selectRaw('paid_sales.quantite_vendue as quantite_vendue')
            ->selectRaw('carousel_images.image_path as image_carrousel')
            ->with('boutique:id,nom')
            ->orderByDesc('paid_sales.quantite_vendue')
            ->orderBy('produits.id')
            ->limit($limit)
            ->get();
    }
}
