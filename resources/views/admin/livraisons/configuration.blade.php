<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl" style="color:#bd984e;">Destinations et tarifs de livraison</h2>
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
                <h3 style="color:#bd984e;font-weight:bold;">Seuil de livraison gratuite</h3>
                <p style="color:#ccc;margin:6px 0 12px;">Appliqué une seule fois sur le sous-total produits, frais de livraison, douane et taxes exclus. Valeur en euros.</p>
                <form method="POST" action="{{ route('admin.livraisons.seuil-gratuit.update') }}" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
                    @csrf
                    @method('PATCH')
                    <label>Seuil (€)<input type="number" step="0.01" min="0" max="100000" required name="free_threshold_eur" value="{{ old('free_threshold_eur', number_format($freeThreshold, 2, '.', '')) }}" style="display:block;background:#111;color:#fff;padding:9px;"></label>
                    <button style="background:#bd984e;color:#111;padding:10px 14px;border-radius:8px;font-weight:bold;">Enregistrer le seuil</button>
                </form>
            </section>

            <section style="background:#252525;border:1px solid #bd984e;border-radius:12px;padding:18px;margin-bottom:24px;">
                <h3 style="color:#bd984e;font-weight:bold;font-size:19px;">Ajouter une grille tarifaire manuelle</h3>
                <p style="color:#ccc;margin:8px 0 16px;">
                    La grille est une configuration explicite de la Marketplace, pas un tarif transporteur. Aucune destination n’est activée par défaut. Les devis utilisent le poids total; les dimensions réelles des colis sont à saisir au colisage.
                </p>
                <p style="color:#f3d58b;margin-bottom:16px;">
                    Aucun adaptateur API transporteur n’est actuellement connecté. Ne saisissez pas une grille manuelle comme tarif d’un transporteur.
                </p>
                <form method="POST" action="{{ route('admin.livraisons.tarifs.store') }}">
                    @csrf
                    @include('admin.livraisons._rate-fields', ['rate' => null, 'destinations' => $destinations])
                    <button style="background:#bd984e;color:#111;padding:11px 16px;border-radius:8px;font-weight:bold;margin-top:14px;">Enregistrer le tarif manuel</button>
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
                                    <form method="POST" action="{{ route('admin.livraisons.destinations.update', $destination) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="active" value="0">
                                        <label><input type="checkbox" name="active" value="1" @checked($destination->active)> Activer la destination</label>
                                        <textarea name="customs_notes" maxlength="5000" placeholder="Notes douane et taxes" style="display:block;width:100%;margin-top:8px;background:#111;color:#fff;padding:8px;">{{ old('customs_notes', $destination->customs_notes) }}</textarea>
                                        <button style="background:#333;color:#fff;padding:7px 10px;margin-top:8px;border-radius:6px;">Enregistrer destination</button>
                                    </form>
                                </div>
                                @foreach($destination->rates as $rate)
                                    <form method="POST" action="{{ route('admin.livraisons.tarifs.update', $rate) }}" style="border-top:1px solid #383838;margin-top:14px;padding-top:14px;">
                                        @csrf
                                        @method('PATCH')
                                        @include('admin.livraisons._rate-fields', ['rate' => $rate, 'destinations' => $destinations])
                                        <button style="background:#bd984e;color:#111;padding:9px 13px;border-radius:7px;font-weight:bold;margin-top:12px;">Mettre à jour ce tarif</button>
                                    </form>
                                @endforeach
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </main>
</x-app-layout>
