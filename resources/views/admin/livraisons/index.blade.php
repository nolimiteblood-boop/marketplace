<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl" style="color:#bd984e;">Collectes et colis</h2>
            <a href="{{ route('admin.livraisons.configuration') }}" style="color:#bd984e;">Zones et tarifs</a>
        </div>
    </x-slot>

    <main style="background:#111;min-height:80vh;padding:28px 16px;color:#fff;">
        <div style="max-width:1200px;margin:auto;">
            @if(session('success'))
                <p style="background:#173d29;padding:12px;border-radius:8px;margin-bottom:16px;">{{ session('success') }}</p>
            @endif
            @if($errors->any())
                <div style="background:#481f1f;padding:12px;border-radius:8px;margin-bottom:16px;">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div style="display:grid;gap:14px;">
                @forelse($packages as $package)
                    <article style="background:#1c1c1c;border:1px solid #383838;border-radius:12px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <div>
                                <h3 style="color:#bd984e;font-weight:bold;">
                                    Commande {{ $package->commande->numero }} · Colis #{{ $package->id }}
                                </h3>
                                <p>{{ $package->boutique->nom }} — {{ $package->commande->adresseLivraison?->ville }}, {{ $package->commande->adresseLivraison?->pays }}</p>
                                <p style="color:#aaa;">{{ str_replace('_', ' ', $package->status) }} · {{ $package->weight_grams ?? 'À peser' }} g</p>
                                @foreach($package->lignes as $packageLine)
                                    <p style="color:#ccc;">{{ $packageLine->ligneCommande->produit->nom }} × {{ $packageLine->quantity }}</p>
                                @endforeach
                            </div>
                            @if($package->status === 'ready_for_pickup')
                                <form method="POST" action="{{ route('admin.livraisons.colis.recuperer', $package) }}">
                                    @csrf
                                    <button style="background:#bd984e;color:#111;padding:10px 14px;border-radius:8px;font-weight:bold;">
                                        Confirmer la récupération physique
                                    </button>
                                </form>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.livraisons.colis.update', $package) }}"
                              style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;margin-top:16px;">
                            @csrf
                            @method('PATCH')
                            <label>Poids (g)<input required type="number" min="1" name="weight_grams" value="{{ old('weight_grams', $package->weight_grams) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>Longueur (cm)<input required type="number" step="0.01" min="0.1" name="length_cm" value="{{ old('length_cm', $package->length_cm) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>Largeur (cm)<input required type="number" step="0.01" min="0.1" name="width_cm" value="{{ old('width_cm', $package->width_cm) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>Hauteur (cm)<input required type="number" step="0.01" min="0.1" name="height_cm" value="{{ old('height_cm', $package->height_cm) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>Transporteur (si confirmé)<input name="carrier_name" value="{{ old('carrier_name', $package->carrier_name) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>Numéro de suivi<input name="tracking_number" value="{{ old('tracking_number', $package->tracking_number) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <label>URL de suivi<input type="url" name="tracking_url" value="{{ old('tracking_url', $package->tracking_url) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;"></label>
                            <button style="align-self:end;background:#bd984e;color:#111;padding:9px;border-radius:8px;font-weight:bold;">Enregistrer le colisage</button>
                        </form>

                        <form method="POST" action="{{ route('admin.livraisons.colis.evenements.store', $package) }}"
                              style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid #383838;">
                            @csrf
                            <label>Étape
                                <select name="stage" required style="display:block;width:100%;background:#111;color:#fff;padding:8px;">
                                    @foreach($eventTypes as $eventType)
                                        <option value="{{ $eventType->code }}">{{ $eventType->label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Détail / preuve
                                <input name="details" required maxlength="2000" style="display:block;width:100%;background:#111;color:#fff;padding:8px;">
                            </label>
                            <button style="align-self:end;background:#333;color:#fff;padding:9px;border-radius:8px;">Enregistrer l’étape</button>
                        </form>

                        @if($package->events->isNotEmpty())
                            <ol style="margin-top:12px;border-top:1px solid #383838;padding-top:10px;">
                                @foreach($package->events->sortBy('occurred_at') as $event)
                                    <li style="color:#ccc;margin:6px 0;">
                                        {{ $event->occurred_at->format('d/m/Y à H:i') }} —
                                        {{ $event->eventType?->label ?? str_replace('_', ' ', $event->stage) }}
                                        @if($event->details)<span style="color:#999;"> · {{ $event->details }}</span>@endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif

                        @if($package->commande->statut_paiement === 'en_attente' && !$package->commande->stripe_checkout_session_id)
                            <form method="POST" action="{{ route('admin.livraisons.commandes.recalculer-devis', $package->commande) }}" style="margin-top:12px;">
                                @csrf
                                <button style="background:#333;color:#bd984e;padding:9px 12px;border-radius:8px;">
                                    Recalculer le devis avec le poids réel de tous les colis
                                </button>
                            </form>
                        @endif

                        @if($package->status === 'waiting')
                            <div style="margin-top:16px;padding-top:12px;border-top:1px solid #383838;">
                                <p style="color:#bd984e;font-weight:bold;">Diviser une ligne entre deux colis</p>
                                @foreach($package->lignes as $packageLine)
                                    @if($packageLine->quantity > 1)
                                        <form method="POST" action="{{ route('admin.livraisons.colis.diviser', $package) }}"
                                              style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px;">
                                            @csrf
                                            <input type="hidden" name="ligne_commande_id" value="{{ $packageLine->ligne_commande_id }}">
                                            <span>{{ $packageLine->ligneCommande->produit->nom }} · {{ $packageLine->quantity }} disponibles</span>
                                            <input required type="number" name="quantity" min="1" max="{{ $packageLine->quantity - 1 }}" placeholder="Quantité à déplacer" style="background:#111;color:#fff;padding:8px;">
                                            <button style="background:#333;color:#fff;padding:8px 12px;border-radius:6px;">Créer un colis séparé</button>
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <p style="color:#aaa;">Aucun colis enregistré.</p>
                @endforelse
            </div>

            <div style="margin-top:20px;">{{ $packages->links() }}</div>
        </div>
    </main>
</x-app-layout>
