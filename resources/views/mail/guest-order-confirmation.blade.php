<h1>Merci pour votre commande {{ $firstName }} !</h1>

<p>Votre paiement de la commande <strong>{{ $orderNumber }}</strong> a été confirmé.</p>

<p>
    Montant : <strong>{{ number_format((float) $total, 2, ',', ' ') }} {{ $currency }}</strong>
</p>

<p>Retrouvez le statut de votre commande et ses informations de livraison grâce à ce lien personnel :</p>

<p><a href="{{ $trackingUrl }}">Suivre ma commande</a></p>

<p>Conservez ce lien : il donne accès aux détails de votre commande.</p>
