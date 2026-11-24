<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Commande;
use App\Models\Boutique;

class NouvelleCommandeCommercant extends Notification
{
    use Queueable;

    protected $commande;
    protected $boutique;
    protected $montant;

    public function __construct(
        Commande $commande,
        Boutique $boutique,
        float $montant
    ) {
        $this->commande = $commande;
        $this->boutique = $boutique;
        $this->montant = $montant;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'nouvelle_commande_commercant',
            'titre' => 'Nouvelle commande reçue',
            'message' => 'Tu as reçu une nouvelle commande pour ta boutique '
                . $this->boutique->nom . '.',
            'commande_id' => $this->commande->id,
            'numero' => $this->commande->numero,
            'boutique_id' => $this->boutique->id,
            'montant' => round($this->montant, 2),
        ];
    }
}
