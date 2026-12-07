<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl" style="color:#bd984e;">Zones et tarifs de livraison</h2>
            <a href="{{ route('admin.livraisons.index') }}" style="color:#bd984e;">File des colis</a>
        </div>
    </x-slot>

    <main style="background:#111;min-height:80vh;padding:28px 16px;color:#fff;">
        <div style="max-width:1100px;margin:auto;">
            @if(session('success'))
                <p style="background:#173d29;padding:12px;border-radius:8px;margin-bottom:16px;">{{ session('success') }}</p>
            @endif
            @if($errors->any())
                <div style="background:#481f1f;padding:12px;border-radius:8px;margin-bottom:16px;">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <section style="background:#1c1c1c;border:1px solid #383838;border-radius:12px;padding:18px;margin-bottom:20px;">
                <h3 style="color:#bd984e;font-weight:bold;">Conversion des devises</h3>
                <p style="color:#ccc;margin:6px 0 12px;">Les tarifs et seuils sont saisis en euros. Pour une devise Stripe différente, le taux quotidien de la BCE doit être activé; un taux indisponible ou trop ancien bloque le devis.</p>
                <form method="POST" action="{{ route('admin.livraisons.providers.update') }}" style="display:grid;gap:12px;">
                    @csrf
                    @method('PATCH')
                    <label>
                        <input type="hidden" name="fx_enabled" value="0">
                        <input type="checkbox" name="fx_enabled" value="1" @checked(old('fx_enabled', $deliverySettings['fx_enabled'] ?? '0') === '1')>
                        Autoriser les conversions BCE pour les devis non-EUR
                    </label>
                    <button style="justify-self:start;background:#bd984e;color:#111;padding:10px 14px;border-radius:8px;font-weight:bold;">Enregistrer</button>
                </form>
            </section>

            <section style="background:#252525;border:1px solid #bd984e;border-radius:12px;padding:18px;margin-bottom:24px;">
                <h3 style="color:#bd984e;font-weight:bold;font-size:19px;">Ajouter une tranche tarifaire</h3>
                <p style="color:#ccc;margin:8px 0 16px;">
                    Saisis chaque plage de poids et de quantité, puis son forfait, son prix au kilo et ses suppléments. Les champs tarifaires et horaires sont volontairement vides : aucune grille de prix n’est préconfigurée.
                </p>
                <form method="POST" action="{{ route('admin.livraisons.tarifs.store') }}">
                    @csrf
                    @include('admin.livraisons._rate-fields', ['rate' => null, 'destinations' => $destinations])
                    <button style="background:#bd984e;color:#111;padding:11px 16px;border-radius:8px;font-weight:bold;margin-top:14px;">Enregistrer la tranche</button>
                </form>
            </section>

            @foreach($destinations as $region => $regionalDestinations)
                <section style="margin-bottom:28px;">
                    <h3 style="color:#bd984e;font-weight:bold;font-size:20px;margin-bottom:12px;">{{ $region }}</h3>
                    <div style="display:grid;gap:12px;">
                        @foreach($regionalDestinations as $destination)
                            <article style="background:#1c1c1c;border:1px solid #383838;border-radius:10px;padding:16px;">
                                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                                    <div>
                                        <strong>{{ $destination->name }}</strong> <span style="color:#aaa;">({{ $destination->code }})</span>
                                        <p style="color:#aaa;">{{ $destination->classification }} · {{ $destination->active ? 'Activée' : 'Inactive — non livrable' }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('admin.livraisons.destinations.update', $destination) }}" style="display:grid;gap:8px;min-width:min(100%,340px);">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="active" value="0">
                                        <label><input type="checkbox" name="active" value="1" @checked($destination->active)> Activer la destination</label>
                                        <label>Seuil gratuit normal (€)
                                            <input type="number" step="0.01" min="0" max="100000" required name="normal_free_threshold_eur" value="{{ old('normal_free_threshold_eur', number_format((float) $destination->normal_free_threshold_eur, 2, '.', '')) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;">
                                        </label>
                                        <label>Seuil gratuit express (€) — vide = désactivé
                                            <input type="number" step="0.01" min="0" max="100000" name="express_free_threshold_eur" value="{{ old('express_free_threshold_eur', $destination->express_free_threshold_eur === null ? '' : number_format((float) $destination->express_free_threshold_eur, 2, '.', '')) }}" style="display:block;width:100%;background:#111;color:#fff;padding:8px;">
                                        </label>
                                        <textarea name="customs_notes" maxlength="5000" placeholder="Notes douane et taxes" style="display:block;width:100%;background:#111;color:#fff;padding:8px;">{{ old('customs_notes', $destination->customs_notes) }}</textarea>
                                        <button style="justify-self:start;background:#333;color:#fff;padding:7px 10px;border-radius:6px;">Enregistrer destination</button>
                                    </form>
                                </div>
                                @foreach($destination->rates as $rate)
                                    <form method="POST" action="{{ route('admin.livraisons.tarifs.update', $rate) }}" style="border-top:1px solid #383838;margin-top:14px;padding-top:14px;">
                                        @csrf
                                        @method('PATCH')
                                        @include('admin.livraisons._rate-fields', ['rate' => $rate, 'destinations' => $destinations])
                                        <button style="background:#bd984e;color:#111;padding:9px 13px;border-radius:7px;font-weight:bold;margin-top:12px;">Mettre à jour cette tranche</button>
                                    </form>
                                    <section style="margin-top:12px;padding:12px;background:#151515;border:1px solid #383838;border-radius:8px;">
                                        <h4 style="color:#bd984e;font-weight:bold;">Suppléments indépendants par tranche</h4>
                                        <p style="color:#aaa;margin:4px 0 10px;">Un supplément de poids et un supplément de quantité peuvent s’ajouter séparément au forfait. Les montants sont saisis en euros; aucune valeur n’est préremplie.</p>
                                        @foreach($rate->supplements as $supplement)
                                            <div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin:8px 0;padding-top:8px;border-top:1px solid #333;">
                                                <form method="POST" action="{{ route('admin.livraisons.tarifs.supplements.update', [$rate, $supplement]) }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label>Type
                                                        <select name="basis" required style="display:block;background:#111;color:#fff;padding:8px;">
                                                            <option value="weight" @selected($supplement->basis === 'weight')>Poids (g)</option>
                                                            <option value="quantity" @selected($supplement->basis === 'quantity')>Quantité (articles)</option>
                                                        </select>
                                                    </label>
                                                    <label>Minimum
                                                        <input type="number" name="min_value" min="1" max="1000000" required value="{{ $supplement->min_value }}" style="display:block;width:120px;background:#111;color:#fff;padding:8px;">
                                                    </label>
                                                    <label>Maximum
                                                        <input type="number" name="max_value" min="2" max="1000000" required value="{{ $supplement->max_value }}" style="display:block;width:120px;background:#111;color:#fff;padding:8px;">
                                                    </label>
                                                    <label>Supplément (€)
                                                        <input type="number" name="amount_eur" min="0" step="0.01" max="100000" required value="{{ $supplement->amount_eur }}" style="display:block;width:140px;background:#111;color:#fff;padding:8px;">
                                                    </label>
                                                    <input type="hidden" name="active" value="0">
                                                    <label><input type="checkbox" name="active" value="1" @checked($supplement->active)> Actif</label>
                                                    <button style="background:#333;color:#fff;padding:8px 10px;border-radius:6px;">Modifier</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.livraisons.tarifs.supplements.destroy', [$rate, $supplement]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button style="background:#512929;color:#fff;padding:8px 10px;border-radius:6px;">Supprimer</button>
                                                </form>
                                            </div>
                                        @endforeach
                                        <form method="POST" action="{{ route('admin.livraisons.tarifs.supplements.store', $rate) }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin-top:12px;padding-top:10px;border-top:1px solid #333;">
                                            @csrf
                                            <label>Type
                                                <select name="basis" required style="display:block;background:#111;color:#fff;padding:8px;">
                                                    <option value="weight">Poids (g)</option>
                                                    <option value="quantity">Quantité (articles)</option>
                                                </select>
                                            </label>
                                            <label>Minimum
                                                <input type="number" name="min_value" min="1" max="1000000" required style="display:block;width:120px;background:#111;color:#fff;padding:8px;">
                                            </label>
                                            <label>Maximum
                                                <input type="number" name="max_value" min="2" max="1000000" required style="display:block;width:120px;background:#111;color:#fff;padding:8px;">
                                            </label>
                                            <label>Supplément (€)
                                                <input type="number" name="amount_eur" min="0" step="0.01" max="100000" required style="display:block;width:140px;background:#111;color:#fff;padding:8px;">
                                            </label>
                                            <input type="hidden" name="active" value="0">
                                            <label><input type="checkbox" name="active" value="1" checked> Actif</label>
                                            <button style="background:#bd984e;color:#111;padding:8px 10px;border-radius:6px;">Ajouter la tranche</button>
                                        </form>
                                    </section>
                                    <div style="margin-top:8px;">
                                        @if($rate->commandes_count > 0)
                                            <p style="color:#aaa;">Tarif utilisé par {{ $rate->commandes_count }} commande(s) : désactive-le pour le retraiter sans modifier l’historique.</p>
                                        @else
                                            <form method="POST" action="{{ route('admin.livraisons.tarifs.destroy', $rate) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button style="background:#512929;color:#fff;padding:8px 10px;border-radius:6px;">Supprimer ce tarif inutilisé</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section style="background:#1c1c1c;border:1px solid #383838;border-radius:12px;padding:18px;margin-bottom:20px;">
                <h3 style="color:#bd984e;font-weight:bold;">Étapes et statuts des colis</h3>
                <p style="color:#ccc;margin:6px 0 14px;">Les événements peuvent être ajoutés librement, sans ordre imposé. Modifie leur libellé ou désactive une étape; les événements déjà enregistrés restent conservés.</p>
                <form method="POST" action="{{ route('admin.livraisons.evenements.store') }}" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin-bottom:18px;">
                    @csrf
                    <label>Nouvelle étape
                        <input required name="label" maxlength="120" value="{{ old('label') }}" style="display:block;background:#111;color:#fff;padding:9px;">
                    </label>
                    <button style="background:#bd984e;color:#111;padding:10px 14px;border-radius:8px;font-weight:bold;">Ajouter l’étape</button>
                </form>
                <div style="display:grid;gap:10px;">
                    @foreach($eventTypes as $eventType)
                        <form method="POST" action="{{ route('admin.livraisons.evenements.update', $eventType) }}" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;padding-top:10px;border-top:1px solid #383838;">
                            @csrf
                            @method('PATCH')
                            <label>Libellé
                                <input required name="label" maxlength="120" value="{{ $eventType->label }}" style="display:block;background:#111;color:#fff;padding:9px;">
                            </label>
                            <input type="hidden" name="active" value="0">
                            <label><input type="checkbox" name="active" value="1" @checked($eventType->active)> Active</label>
                            <button style="background:#333;color:#fff;padding:9px 13px;border-radius:7px;">Enregistrer</button>
                        </form>
                    @endforeach
                </div>
            </section>
        </div>
    </main>
</x-app-layout>
