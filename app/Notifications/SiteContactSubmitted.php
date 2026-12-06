<?php

namespace App\Notifications;

use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SiteContactSubmitted extends Notification
{
    use Queueable;

    public function __construct(private readonly ContactSubmission $submission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'contact_site',
            'titre' => 'Nouveau message de contact',
            'message' => 'Un visiteur a envoyé un message via le formulaire du site.',
            'contact_submission_id' => $this->submission->id,
        ];
    }
}
