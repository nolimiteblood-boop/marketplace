<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MessageReceived extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Conversation $conversation,
        private readonly Message $message,
        private readonly bool $merchantReply
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $boutique = $this->conversation->boutique;

        return [
            'type' => $this->merchantReply ? 'reponse_commercant' : 'nouveau_message',
            'titre' => $this->merchantReply
                ? 'Réponse de ' . $boutique->nom
                : 'Nouveau message',
            'message' => $this->merchantReply
                ? 'La boutique ' . $boutique->nom . ' a répondu à votre conversation.'
                : 'Vous avez reçu un nouveau message concernant la boutique ' . $boutique->nom . '.',
            'conversation_id' => $this->conversation->id,
            'message_id' => $this->message->id,
        ];
    }
}
