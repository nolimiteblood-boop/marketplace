<?php

namespace App\Mail;

use App\Models\Commande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GuestOrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Commande $commande,
        public string $trackingUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirmation de votre commande '.$this->commande->numero,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.guest-order-confirmation',
            with: [
                'firstName' => $this->commande->customer_first_name,
                'orderNumber' => $this->commande->numero,
                'total' => $this->commande->total,
                'currency' => strtoupper($this->commande->currency ?: 'eur'),
                'trackingUrl' => $this->trackingUrl,
            ],
        );
    }
}
