<?php

namespace App\Notifications;

use App\Models\DemandeCommercant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NouvelleDemandeCommercant extends Notification
{
    use Queueable;

    protected $demande;

    public function __construct(DemandeCommercant $demande)
    {
        $this->demande = $demande;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'nouvelle_demande_commercant',
            'titre' => 'Nouvelle demande de commerçant',
            'message' => 'Une nouvelle demande a été déposée pour la boutique '
                . $this->demande->nom_boutique . '.',
            'demande_id' => $this->demande->id,
            'user_id' => $this->demande->user_id,
            'nom_boutique' => $this->demande->nom_boutique,
        ];
    }
}
