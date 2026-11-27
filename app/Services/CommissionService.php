<?php

namespace App\Services;

use App\Models\PaiementBoutique;

class CommissionService
{
    /**
     * Calcule la commission pour un montant.
     */
    public function calculer(float $montant): array
    {
        $taux = (float) config('services.stripe.platform_fee_percent', 10);

        if (!is_finite($montant) || $montant < 0 || $taux < 0 || $taux > 100) {
            throw new \InvalidArgumentException(
                'Montant ou taux de commission invalide.'
            );
        }

        $montantCentimes = (int) round($montant * 100);
        $commissionCentimes = (int) round(
            $montantCentimes * $taux / 100
        );

        return [
            'montant_brut' => $montantCentimes / 100,
            'commission_plateforme' => $commissionCentimes / 100,
            'montant_net' => ($montantCentimes - $commissionCentimes) / 100,
        ];
    }

    /**
     * Calcule les montants de chaque boutique dans une commande.
     */
    public function calculerParBoutique(iterable $lignes): array
    {
        $groupes = collect($lignes)->groupBy('boutique_id');

        $montantsBruts = [];

        foreach ($groupes as $boutiqueId => $articles) {
            $montantCentimes = 0;

            foreach ($articles as $article) {
                $prixCentimes = (int) round(
                    (float) $article->prix_unitaire * 100
                );

                $quantite = (int) $article->quantite;

                if ($prixCentimes < 0 || $quantite < 1) {
                    throw new \InvalidArgumentException(
                        'Prix ou quantité invalide.'
                    );
                }

                $montantCentimes += $prixCentimes * $quantite;
            }

            $montantsBruts[$boutiqueId] = $montantCentimes;
        }

        $totalCentimes = array_sum($montantsBruts);
        $commissionTotale = (int) round(
            $totalCentimes
            * (float) config('services.stripe.platform_fee_percent', 10)
            / 100
        );

        $resultats = [];
        $commissionAttribuee = 0;
        $dernierBoutiqueId = array_key_last($montantsBruts);

        foreach ($montantsBruts as $boutiqueId => $montantBrut) {
            if ($boutiqueId === $dernierBoutiqueId) {
                $commission = $commissionTotale - $commissionAttribuee;
            } else {
                $commission = (int) round(
                    $montantBrut
                    * (float) config('services.stripe.platform_fee_percent', 10)
                    / 100
                );

                $commissionAttribuee += $commission;
            }

            $resultats[$boutiqueId] = [
                'montant_brut' => $montantBrut / 100,
                'commission_plateforme' => $commission / 100,
                'montant_net' => ($montantBrut - $commission) / 100,
            ];
        }

        return $resultats;
    }

    /**
     * Enregistre les paiements prévus pour chaque boutique.
     */
    public function enregistrerPaiementsBoutiques($commande): void
    {
        $commande->loadMissing('lignes');

        $paiements = $this->calculerParBoutique($commande->lignes);

        foreach ($paiements as $boutiqueId => $montants) {
            PaiementBoutique::updateOrCreate(
                [
                    'commande_id' => $commande->id,
                    'boutique_id' => $boutiqueId,
                ],
                [
                    'montant_brut' => $montants['montant_brut'],
                    'commission_plateforme' => $montants['commission_plateforme'],
                    'montant_net' => $montants['montant_net'],
                    'statut_paiement' => 'en_attente',
                ]
            );
        }
    }
}
