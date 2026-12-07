<?php

namespace App\Notifications;

use App\Models\DeliveryEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DeliveryMilestoneNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly DeliveryEvent $event)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'delivery_milestone',
            'commande_id' => $this->event->commande_id,
            'package_id' => $this->event->package_id,
            'stage' => $this->event->stage,
            'message' => $this->event->details
                ?: ($this->event->eventType?->label ?? str_replace('_', ' ', $this->event->stage)),
        ];
    }
}
