
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des avis - Administration</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f7f3ed;
            color: #3d3028;
            font-family: Arial, sans-serif;
        }

        .conteneur {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #65452f;
        }

        .retour {
            display: inline-block;
            margin-bottom: 20px;
            color: #805638;
            text-decoration: none;
        }

        .message {
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #e2f3e5;
            color: #246b35;
        }

        .carte {
            background: white;
            padding: 22px;
            margin-bottom: 18px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .etoiles {
            color: #d69b24;
            font-size: 20px;
        }

        .statut {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
        }

        .valide {
            background: #dff3e3;
            color: #26713a;
        }

        .masque {
            background: #fce8df;
            color: #a04425;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        button {
            padding: 10px 16px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            color: white;
        }

        .bouton-statut {
            background: #805638;
        }

        .bouton-supprimer {
            background: #b83b32;
        }

        .vide {
            padding: 25px;
            background: white;
            border-radius: 10px;
            text-align: center;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="conteneur">

    <a href="{{ route('dashboard') }}" class="retour">
        ← Retour au tableau de bord
    </a>

    <h1>Gestion des avis clients</h1>

    <p>Consulte les avis publiés sur les produits de la marketplace.</p>

    @if(session('success'))
        <div class="message">
            {{ session('success') }}
        </div>
    @endif

    @if($avis->isEmpty())
        <div class="vide">
            Aucun avis pour le moment.
        </div>
    @else

        @foreach($avis as $unAvis)

            <div class="carte">

                <h3>
                    Produit : {{ $unAvis->produit->nom ?? 'Produit supprimé' }}
                </h3>

                <p>
                    Client :
                    {{ $unAvis->utilisateur->name ?? 'Utilisateur inconnu' }}
                </p>

                <p class="etoiles">
                    @for($i = 1; $i <= 5; $i++)
                        {{ $i <= $unAvis->note ? '★' : '☆' }}
                    @endfor
                </p>

                <p>
                    {{ $unAvis->commentaire ?: 'Aucun commentaire.' }}
                </p>

                <p>
                    Publié le {{ $unAvis->created_at->format('d/m/Y à H:i') }}
                </p>

                @if($unAvis->valide)
                    <span class="statut valide">Avis visible</span>
                @else
                    <span class="statut masque">Avis masqué</span>
                @endif

                <div class="actions">

                    <form method="POST"
                          action="{{ route('admin.avis.update', $unAvis->id) }}">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="bouton-statut">
                            {{ $unAvis->valide ? 'Masquer cet avis' : 'Valider cet avis' }}
                        </button>
                    </form>

                    <form method="POST"
                          action="{{ route('admin.avis.destroy', $unAvis->id) }}"
                          onsubmit="return confirm('Veux-tu vraiment supprimer cet avis ?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="bouton-supprimer">
                            Supprimer
                        </button>
                    </form>

                </div>

            </div>

        @endforeach

    @endif

</div>

</body>
</html>
