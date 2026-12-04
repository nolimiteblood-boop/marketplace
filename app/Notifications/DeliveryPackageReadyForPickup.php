<?php

namespace App\Notifications;

use App\Models\DeliveryPackage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DeliveryPackageReadyForPickup extends Notification
{
    use Queueable;

    public function __construct(private readonly DeliveryPackage $package)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'delivery_package_ready',
            'commande_id' => $this->package->commande_id,
            'package_id' => $this->package->id,
            'boutique' => $this->package->boutique?->nom,
            'message' => 'Un colis est prêt pour la collecte centralisée.',
        ];
    }
}
