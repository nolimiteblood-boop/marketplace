<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl" style="color:#bd984e;">Mes favoris</h2>
    </x-slot>

    <div style="min-height:75vh;background:#111;padding:32px 16px;color:#fff;">
        <div style="max-width:1100px;margin:auto;">
            <p style="color:#aaa;margin-bottom:24px;">Les produits que tu souhaites retrouver plus tard.</p>

            @if(session('success'))
                <div style="padding:14px;margin-bottom:18px;background:#173d29;color:#8ee0a9;">
                    {{ session('success') }}
                </div>
            @endif

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:18px;">
                @forelse($favoris as $produit)
                    <article style="padding:20px;background:#1c1c1c;border:1px solid #333;">
                        <p style="color:#bd984e;font-size:12px;">{{ $produit->boutique?->nom ?? 'Boutique partenaire' }}</p>
                        <h3 style="margin:8px 0;color:#fff;font-size:19px;">{{ $produit->nom }}</h3>
                        <p style="color:#aaa;margin-bottom:15px;">{{ number_format((float) $produit->prix, 2, ',', ' ') }} €</p>
                        @if($produit->actif)
                            <a href="{{ route('produits.show', $produit) }}" style="color:#bd984e;">Voir le produit →</a>
                        @else
                            <p style="color:#aaa;">Ce produit n’est plus disponible.</p>
                        @endif
                        <form action="{{ route('favoris.destroy', $produit) }}" method="POST" style="margin-top:16px;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="padding:9px 13px;background:#292929;color:#fff;border:1px solid #444;cursor:pointer;">
                                Retirer des favoris
                            </button>
                        </form>
                    </article>
                @empty
                    <div style="padding:35px;background:#1c1c1c;border:1px solid #333;">
                        <h3 style="margin-bottom:10px;">Ta liste est vide</h3>
                        <p style="color:#aaa;margin-bottom:16px;">Enregistre un produit avec le bouton favori de sa fiche.</p>
                        <a href="{{ route('accueil') }}" style="color:#bd984e;">Découvrir les produits →</a>
                    </div>
                @endforelse
            </div>
            <div style="margin-top:24px;">{{ $favoris->links() }}</div>
        </div>
    </div>
</x-app-layout>
