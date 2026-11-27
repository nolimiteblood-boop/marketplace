
@extends('layouts.app')

@section('content')
<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="mb-0">Paiement de ta commande</h3>
                </div>

                <div class="card-body">

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    <h5>Récapitulatif</h5>

                    <p>
                        <strong>Numéro de commande :</strong>
                        {{ $commande->numero }}
                    </p>

                    <p>
                        <strong>Date :</strong>
                        {{ $commande->created_at->format('d/m/Y à H:i') }}
                    </p>

                    <p>
                        <strong>Montant total :</strong>
                        {{ number_format($commande->total, 2, ',', ' ') }} €
                    </p>

                    <hr>

                    <h5>Produits commandés</h5>

                    @foreach($commande->lignes as $ligne)
                        <div class="d-flex justify-content-between mb-2">
                            <span>
                                {{ $ligne->produit->nom ?? 'Produit' }}
                                × {{ $ligne->quantite }}
                            </span>

                            <span>
                                {{ number_format($ligne->prix_unitaire * $ligne->quantite, 2, ',', ' ') }} €
                            </span>
                        </div>
                    @endforeach

                    <hr>

                    <div class="d-flex justify-content-between mb-4">
                        <strong>Total à payer</strong>
                        <strong>
                            {{ number_format($commande->total, 2, ',', ' ') }} €
                        </strong>
                    </div>

                    @if($commande->statut_paiement === 'en_attente')

                        @if(config('services.stripe.secret'))

                            <div class="alert alert-info">
                                Tu vas être redirigé vers la page de paiement sécurisé Stripe.
                            </div>

                            <form action="{{ route('paiements.checkout', $commande) }}"
                                  method="POST">
                                @csrf

                                <button type="submit" class="btn btn-primary w-100 mb-3">
                                    Confirmer et payer
                                </button>
                            </form>

                        @else

                            <div class="alert alert-warning">
                                Stripe n'est pas encore configuré.
                                Aucun paiement ne peut être effectué pour le moment.
                            </div>

                            <button type="button" class="btn btn-secondary w-100 mb-3" disabled>
                                Paiement bientôt disponible
                            </button>

                        @endif

                    @elseif($commande->statut_paiement === 'paye')

                        <div class="alert alert-success">
                            Cette commande a déjà été payée.
                        </div>

                    @else

                        <div class="alert alert-warning">
                            Cette commande ne peut plus être payée.
                        </div>

                    @endif

                    <a href="{{ route('commandes.show', $commande) }}"
                       class="btn btn-outline-secondary">
                        Retour à ma commande
                    </a>

                </div>
            </div>

        </div>
    </div>

</div>
@endsection
