<?php

namespace App\Notifications;

use App\Models\Commande;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatutCommandeModifie extends Notification
{
    use Queueable;

    protected $commande;

    public function __construct(Commande $commande)
    {
        $this->commande = $commande;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statuts = [
            'en_attente' => 'en attente',
            'confirmee' => 'confirmée',
            'en_preparation' => 'en préparation',
            'expediee' => 'expédiée',
            'livree' => 'livrée',
            'annulee' => 'annulée',
        ];

        $statut = $statuts[$this->commande->statut]
            ?? $this->commande->statut;

        return [
            'type' => 'statut_commande_modifie',
            'titre' => 'Mise à jour de ta commande',
            'message' => 'Ta commande '
                . $this->commande->numero
                . ' est maintenant : '
                . $statut . '.',
            'commande_id' => $this->commande->id,
            'numero' => $this->commande->numero,
            'statut' => $this->commande->statut,
        ];
    }
}
