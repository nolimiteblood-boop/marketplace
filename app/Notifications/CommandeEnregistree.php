<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Commande;

class CommandeEnregistree extends Notification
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
        return [
            'type' => 'commande_enregistree',
            'titre' => 'Nouvelle commande enregistrée',
            'message' => 'Ta commande ' . $this->commande->numero . ' a bien été enregistrée.',
            'commande_id' => $this->commande->id,
            'numero' => $this->commande->numero,
        ];
    }
}
