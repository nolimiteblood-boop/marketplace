<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">Gestion du carrousel</h2>
    </x-slot>

    <style>
        .carousel-admin {
            min-height: 80vh;
            padding: 32px 20px;
            background: #111;
        }

        .carousel-admin-container {
            display: grid;
            max-width: 1200px;
            gap: 24px;
            margin: auto;
        }

        .carousel-admin-card {
            padding: 24px;
            border: 1px solid #333;
            border-radius: 12px;
            background: #202020;
        }

        .carousel-admin-card h1,
        .carousel-admin-card h2,
        .carousel-admin-card h3 {
            color: #fff;
        }

        .carousel-admin-card h1 {
            font-size: 25px;
            font-weight: 700;
        }

        .carousel-admin-card h2 {
            margin-bottom: 8px;
            font-size: 21px;
            font-weight: 700;
        }

        .carousel-admin-card h3 {
            margin-bottom: 8px;
            font-size: 16px;
            font-weight: 700;
        }

        .carousel-admin-description,
        .carousel-admin-help {
            color: #aaa;
            line-height: 1.6;
        }

        .carousel-admin-description {
            margin: 8px 0 20px;
        }

        .carousel-admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr));
            gap: 16px;
        }

        .carousel-admin-item {
            display: grid;
            align-content: start;
            gap: 12px;
            padding: 16px;
            border: 1px solid #383838;
            border-radius: 9px;
            background: #181818;
        }

        .carousel-admin-preview {
            width: 100%;
            max-height: 190px;
            aspect-ratio: 16 / 9;
            border-radius: 6px;
            background: #252525;
            object-fit: cover;
        }

        .carousel-admin-form {
            display: grid;
            gap: 12px;
        }

        .carousel-admin-form label {
            display: grid;
            gap: 6px;
            color: #eee;
            font-size: 13px;
        }

        .carousel-admin-form input,
        .carousel-admin-form textarea {
            width: 100%;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 9px 10px;
            background: #111;
            color: #fff;
        }

        .carousel-admin-form input[type="checkbox"] {
            width: auto;
            accent-color: #bd984e;
        }

        .carousel-admin-button,
        .carousel-admin-delete {
            width: fit-content;
            border: 1px solid #bd984e;
            border-radius: 6px;
            padding: 9px 13px;
            background: #bd984e;
            color: #111;
            font-weight: 700;
            cursor: pointer;
        }

        .carousel-admin-delete {
            border-color: #8d3939;
            background: #552727;
            color: #ffd1ce;
        }

        .carousel-admin-message {
            padding: 12px 14px;
            border-radius: 7px;
            background: #17351f;
            color: #b8e3c2;
        }

        .carousel-admin-errors {
            padding: 12px 14px;
            border-radius: 7px;
            background: #421f1f;
            color: #ffc9c9;
        }

        .carousel-admin-check {
            display: flex !important;
            align-items: center;
            gap: 9px !important;
        }

        @media (max-width: 600px) {
            .carousel-admin {
                padding: 20px 12px;
            }

            .carousel-admin-card {
                padding: 17px;
            }
        }
    </style>

    <main class="carousel-admin">
        <div class="carousel-admin-container">
            @if(session('success'))
                <p class="carousel-admin-message" role="status">{{ session('success') }}</p>
            @endif

            @if($errors->any())
                <div class="carousel-admin-errors" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="carousel-admin-card" aria-labelledby="best-selling-heading">
                <h1 id="best-selling-heading">Meilleures ventes automatiques</h1>
                <p class="carousel-admin-description">
                    Le classement est calculé d’après les quantités présentes dans les commandes payées.
                    Il n’est pas éditorial et aucun produit ne peut être ajouté ou déplacé manuellement.
                </p>

                @if($produitsLesPlusVendus->isNotEmpty())
                    <div class="carousel-admin-grid">
                        @foreach($produitsLesPlusVendus as $produit)
                            @php($imagePath = $produit->image_carrousel ?: $produit->image)
                            <article class="carousel-admin-item">
                                @if($imagePath)
                                    <img class="carousel-admin-preview" src="{{ asset('storage/' . $imagePath) }}"
                                         alt="Image affichée pour {{ $produit->nom }}">
                                @else
                                    <div class="carousel-admin-preview" role="img"
                                         aria-label="Aucune image pour {{ $produit->nom }}"></div>
                                @endif
                                <div>
                                    <h3>{{ $loop->iteration }}. {{ $produit->nom }}</h3>
                                    <p class="carousel-admin-help">
                                        {{ $produit->quantite_vendue }} unité(s) vendue(s)
                                    </p>
                                </div>
                                <form class="carousel-admin-form" method="POST" enctype="multipart/form-data"
                                      action="{{ route('admin.carousel.products.image.update', $produit) }}">
                                    @csrf
                                    <label>
                                        Image personnalisée (JPEG, PNG ou WebP, 2 Mo max)
                                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
                                    </label>
                                    <button class="carousel-admin-button" type="submit">Enregistrer l’image</button>
                                </form>
                                @if($produit->image_carrousel)
                                    <form method="POST"
                                          action="{{ route('admin.carousel.products.image.destroy', $produit) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="carousel-admin-delete" type="submit">
                                            Revenir à l’image du produit
                                        </button>
                                    </form>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="carousel-admin-help">
                        Aucune vente payée n’est enregistrée; les images des produits seront configurables ici
                        lorsqu’ils apparaîtront automatiquement dans le classement.
                    </p>
                @endif
            </section>

            <section class="carousel-admin-card" aria-labelledby="promotion-create-heading">
                <h2 id="promotion-create-heading">Créer une diapositive promotionnelle</h2>
                <p class="carousel-admin-description">
                    Les promotions sont indépendantes du classement des ventes. Elles s’affichent selon leur ordre
                    et leur statut actif.
                </p>
                <form class="carousel-admin-form" method="POST" enctype="multipart/form-data"
                      action="{{ route('admin.carousel.promotions.store') }}">
                    @csrf
                    <label>
                        Texte promotionnel
                        <textarea name="text" rows="3" maxlength="500" required>{{ old('text') }}</textarea>
                    </label>
                    <label>
                        Lien sécurisé (HTTPS)
                        <input type="url" name="destination_url" value="{{ old('destination_url') }}"
                               placeholder="https://exemple.fr/offre" maxlength="2048" required>
                    </label>
                    <label>
                        Image (JPEG, PNG ou WebP, 2 Mo max)
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
                    </label>
                    <label>
                        Ordre d’affichage
                        <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}"
                               min="0" max="9999" required>
                    </label>
                    <input type="hidden" name="active" value="0">
                    <label class="carousel-admin-check">
                        <input type="checkbox" name="active" value="1" checked>
                        Diapositive active
                    </label>
                    <button class="carousel-admin-button" type="submit">Créer la promotion</button>
                </form>
            </section>

            <section class="carousel-admin-card" aria-labelledby="promotions-heading">
                <h2 id="promotions-heading">Diapositives promotionnelles</h2>
                @if($promotions->isNotEmpty())
                    <div class="carousel-admin-grid">
                        @foreach($promotions as $promotion)
                            <article class="carousel-admin-item">
                                <img class="carousel-admin-preview"
                                     src="{{ asset('storage/' . $promotion->image_path) }}" alt="">
                                <form class="carousel-admin-form" method="POST" enctype="multipart/form-data"
                                      action="{{ route('admin.carousel.promotions.update', $promotion) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label>
                                        Texte promotionnel
                                        <textarea name="text" rows="3" maxlength="500" required>{{ $promotion->text }}</textarea>
                                    </label>
                                    <label>
                                        Lien sécurisé (HTTPS)
                                        <input type="url" name="destination_url" value="{{ $promotion->destination_url }}"
                                               maxlength="2048" required>
                                    </label>
                                    <label>
                                        Remplacer l’image (facultatif)
                                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                                    </label>
                                    <label>
                                        Ordre d’affichage
                                        <input type="number" name="sort_order" value="{{ $promotion->sort_order }}"
                                               min="0" max="9999" required>
                                    </label>
                                    <input type="hidden" name="active" value="0">
                                    <label class="carousel-admin-check">
                                        <input type="checkbox" name="active" value="1"
                                               @checked($promotion->active)>
                                        Diapositive active
                                    </label>
                                    <button class="carousel-admin-button" type="submit">Enregistrer</button>
                                </form>
                                <form method="POST"
                                      action="{{ route('admin.carousel.promotions.destroy', $promotion) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="carousel-admin-delete" type="submit">Supprimer la diapositive</button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="carousel-admin-help">Aucune diapositive promotionnelle pour le moment.</p>
                @endif
            </section>
        </div>
    </main>
</x-app-layout>
