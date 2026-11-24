
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $produit->nom }} - MA MARKETPLACE</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #faf8f5;
            color: #29251f;
        }

        a {
            text-decoration: none;
        }

        header {
            background: white;
            padding: 20px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 15px #00000008;
        }

        .logo {
            color: #9b713f;
            font-size: 24px;
            font-weight: bold;
        }

        nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        nav a {
            color: #38332d;
        }

        .panier {
            background: #29251f;
            color: white;
            padding: 12px 18px;
            border-radius: 7px;
        }

        .conteneur {
            max-width: 1150px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .retour {
            display: inline-block;
            color: #9b713f;
            margin-bottom: 25px;
            font-weight: bold;
        }

        .fiche {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 45px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 4px 20px #00000008;
        }

        .image-principale {
            width: 100%;
            height: 450px;
            object-fit: contain;
            background: #f5f0e8;
            border-radius: 12px;
        }

        .image-vide {
            width: 100%;
            height: 450px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f0e8;
            border-radius: 12px;
            font-size: 90px;
        }

        .categorie {
            display: inline-block;
            background: #f3eadf;
            color: #79552e;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .informations h1 {
            font-size: 32px;
            margin-bottom: 20px;
        }

        .prix {
            color: #9b713f;
            font-size: 30px;
            font-weight: bold;
            margin: 25px 0;
        }

        .description {
            color: #666;
            line-height: 1.8;
            margin-bottom: 25px;
            white-space: pre-line;
        }

        .detail {
            margin-bottom: 14px;
            color: #555;
        }

        .detail strong {
            color: #29251f;
        }

        .ajouter {
            display: block;
            width: 100%;
            margin-top: 30px;
            padding: 16px;
            background: #9b713f;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .ajouter:hover {
            background: #76532d;
        }

        .ajouter:disabled {
            background: #999;
            cursor: not-allowed;
        }

        .connexion {
            display: block;
            margin-top: 30px;
            padding: 16px;
            text-align: center;
            background: #29251f;
            color: white;
            border-radius: 8px;
            font-weight: bold;
        }

        .boutique {
            margin-top: 25px;
            padding: 18px;
            background: #faf8f5;
            border-radius: 8px;
        }

        .boutique p {
            margin-top: 8px;
            color: #777;
        }

        /* SECTION AVIS */

        .section-avis {
            margin-top: 50px;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px #00000008;
        }

        .section-avis h2 {
            font-size: 27px;
            margin-bottom: 20px;
        }

        .note-moyenne {
            font-size: 25px;
            color: #9b713f;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .etoiles {
            color: #e5a323;
            font-size: 22px;
            letter-spacing: 2px;
        }

        .avis-carte {
            padding: 20px 0;
            border-bottom: 1px solid #eee;
        }

        .avis-carte p {
            margin-top: 10px;
            line-height: 1.6;
            color: #666;
        }

        .form-avis {
            margin-top: 30px;
            padding: 25px;
            background: #faf8f5;
            border-radius: 10px;
        }

        .form-avis h3 {
            margin-bottom: 12px;
        }

        .form-avis label {
            display: block;
            font-weight: bold;
            margin-top: 15px;
        }

        .form-avis select,
        .form-avis textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-family: Arial, sans-serif;
        }

        .form-avis textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-avis button {
            padding: 13px 22px;
            background: #9b713f;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
        }

        .form-avis button:hover {
            background: #76532d;
        }

        .message-avis {
            margin: 15px 0;
            padding: 12px;
            border-radius: 7px;
            background: #f3eadf;
            color: #79552e;
        }

        .similaires {
            margin-top: 65px;
        }

        .similaires h2 {
            font-size: 27px;
            margin-bottom: 25px;
        }

        .grille {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 22px;
        }

        .carte {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px #00000008;
            color: #29251f;
            transition: 0.2s;
        }

        .carte:hover {
            transform: translateY(-5px);
        }

        .carte img {
            width: 100%;
            height: 190px;
            object-fit: cover;
            background: #f5f0e8;
        }

        .carte-info {
            padding: 15px;
        }

        .carte-info h3 {
            margin-bottom: 10px;
            font-size: 16px;
        }

        .carte-prix {
            color: #9b713f;
            font-weight: bold;
            font-size: 19px;
        }

        footer {
            background: #29251f;
            color: white;
            text-align: center;
            padding: 30px;
            margin-top: 70px;
        }

        @media(max-width: 750px) {
            header {
                flex-direction: column;
                gap: 18px;
            }

            .fiche {
                grid-template-columns: 1fr;
                padding: 20px;
            }

            .image-principale,
            .image-vide {
                height: 300px;
            }

            .informations h1 {
                font-size: 25px;
            }

            .section-avis {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>

    <a href="{{ route('accueil') }}" class="logo">
        MA MARKETPLACE
    </a>

    <nav>
        <a href="{{ route('accueil') }}">Accueil</a>

        @auth
            <a href="{{ route('panier.index') }}" class="panier">
                🛒 Mon panier
            </a>
        @else
            <a href="{{ route('login') }}">Connexion</a>
        @endauth
    </nav>

</header>

<div class="conteneur">

    <a href="{{ route('accueil') }}" class="retour">
        ← Retour aux produits
    </a>

    @if(session('success'))
        <div class="message-avis">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="message-avis">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="message-avis">
            @foreach($errors->all() as $erreur)
                <p>{{ $erreur }}</p>
            @endforeach
        </div>
    @endif

    <!-- FICHE DU PRODUIT -->

    <div class="fiche">

        <div>

            @if($produit->image)

                <img
                    src="{{ asset('storage/' . $produit->image) }}"
                    alt="{{ $produit->nom }}"
                    class="image-principale"
                >

            @else

                <div class="image-vide">
                    📦
                </div>

            @endif

        </div>

        <div class="informations">

            <div class="categorie">
                🗂️ {{ $produit->categorie->nom ?? 'Non classé' }}
            </div>

            <h1>{{ $produit->nom }}</h1>

            <div class="prix">
                {{ number_format((float) $produit->prix, 2, ',', ' ') }} €
            </div>

            <p class="description">
                {{ $produit->description ?: 'Aucune description disponible pour ce produit.' }}
            </p>

            <div class="detail">
                📦 <strong>Stock disponible :</strong>
                {{ $produit->stock }}
            </div>

            <div class="detail">
                🏪 <strong>Boutique :</strong>
                {{ $produit->boutique->nom ?? 'Boutique partenaire' }}
            </div>

            @auth

                <form
                    action="{{ route('panier.ajouter', $produit->id) }}"
                    method="POST"
                >

                    @csrf

                    <button
                        type="submit"
                        class="ajouter"
                        @if($produit->stock < 1) disabled @endif
                    >
                        @if($produit->stock > 0)
                            🛒 Ajouter au panier
                        @else
                            Rupture de stock
                        @endif
                    </button>

                </form>

            @else

                <a href="{{ route('login') }}" class="connexion">
                    Connecte-toi pour acheter
                </a>

            @endauth

            <div class="boutique">

                <strong>À propos de la boutique</strong>

                <p>
                    Découvrez les produits proposés par
                    {{ $produit->boutique->nom ?? 'notre commerçant partenaire' }}.
                </p>

            </div>

        </div>

    </div>

    <!-- SECTION DES AVIS -->

    <section class="section-avis">

        <h2>Avis des clients</h2>

        <div class="note-moyenne">

            {{ number_format((float) $noteMoyenne, 1, ',', ' ') }}/5

            <span class="etoiles">★</span>

            <span style="font-size:15px;color:#777;">
                ({{ $totalAvis }} avis)
            </span>

        </div>

        <!-- LISTE DES AVIS -->

        @forelse($produit->avisValides as $avis)

            <div class="avis-carte">

                <strong>
                    {{ $avis->utilisateur->name ?? 'Client' }}
                </strong>

                <div class="etoiles">

                    @for($i = 1; $i <= 5; $i++)
                        {{ $i <= $avis->note ? '★' : '☆' }}
                    @endfor

                </div>

                <p>
                    {{ $avis->commentaire ?: 'Aucun commentaire.' }}
                </p>

                <small style="color:#999;">
                    {{ $avis->created_at->format('d/m/Y') }}
                </small>

            </div>

        @empty

            <p>
                Aucun avis pour le moment.
                Sois le premier à donner ton avis !
            </p>

        @endforelse

        <!-- FORMULAIRE POUR LAISSER UN AVIS -->

        @auth

            <div class="form-avis">

                <h3>Donner mon avis</h3>

                <p>
                    Tu dois avoir acheté ce produit et avoir un paiement confirmé
                    pour pouvoir publier un avis.
                </p>

                <form
                    action="{{ route('avis.store', $produit->id) }}"
                    method="POST"
                >

                    @csrf

                    <label for="note">
                        Ta note :
                    </label>

                    <select name="note" id="note" required>

                        <option value="">Choisir une note</option>

                        <option value="5" {{ old('note') == 5 ? 'selected' : '' }}>
                            ★★★★★ - Excellent
                        </option>

                        <option value="4" {{ old('note') == 4 ? 'selected' : '' }}>
                            ★★★★ - Très bien
                        </option>

                        <option value="3" {{ old('note') == 3 ? 'selected' : '' }}>
                            ★★★ - Bien
                        </option>

                        <option value="2" {{ old('note') == 2 ? 'selected' : '' }}>
                            ★★ - Moyen
                        </option>

                        <option value="1" {{ old('note') == 1 ? 'selected' : '' }}>
                            ★ - Mauvais
                        </option>

                    </select>

                    <label for="commentaire">
                        Ton commentaire :
                    </label>

                    <textarea
                        name="commentaire"
                        id="commentaire"
                        maxlength="2000"
                        placeholder="Partage ton expérience avec ce produit..."
                    >{{ old('commentaire') }}</textarea>

                    <button type="submit">
                        Publier mon avis
                    </button>

                </form>

            </div>

        @else

            <p>
                <a href="{{ route('login') }}" style="color:#9b713f;font-weight:bold;">
                    Connecte-toi
                </a>
                pour donner ton avis.
            </p>

        @endauth

    </section>

    <!-- PRODUITS SIMILAIRES -->

    @if($produitsSimilaires->isNotEmpty())

        <section class="similaires">

            <h2>Vous aimerez aussi</h2>

            <div class="grille">

                @foreach($produitsSimilaires as $article)

                    <a
                        href="{{ route('produits.show', $article->id) }}"
                        class="carte"
                    >

                        @if($article->image)

                            <img
                                src="{{ asset('storage/' . $article->image) }}"
                                alt="{{ $article->nom }}"
                            >

                        @else

                            <div class="image-vide" style="height:190px;">
                                📦
                            </div>

                        @endif

                        <div class="carte-info">

                            <h3>{{ $article->nom }}</h3>

                            <div class="carte-prix">
                                {{ number_format((float) $article->prix, 2, ',', ' ') }} €
                            </div>

                        </div>

                    </a>

                @endforeach

            </div>

        </section>

    @endif

</div>

<footer>
    © {{ date('Y') }} MA MARKETPLACE - Tous droits réservés.
</footer>

</body>
</html>
