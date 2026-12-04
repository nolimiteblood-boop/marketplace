
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            🗂️ Gestion des catégories
        </h2>
    </x-slot>

    <style>
        .categories-page {
            background: #111;
            min-height: 80vh;
            padding: 35px 20px;
        }

        .categories-container {
            max-width: 1100px;
            margin: auto;
        }

        .categories-card {
            background: #1c1c1c;
            padding: 28px;
            border-radius: 13px;
            box-shadow: 0 4px 18px #00000044;
        }

        .categories-title {
            font-size: 24px;
            font-weight: bold;
            color: #fff;
            margin-bottom: 8px;
        }

        .categories-description {
            color: #aaa;
            margin-bottom: 25px;
        }

        .add-button {
            display: inline-block;
            background: #bd984e;
            color: #111;
            color: white;
            padding: 12px 18px;
            border-radius: 7px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .add-button:hover {
            background: #d6b36a;
        }

        .categories-table {
            width: 100%;
            border-collapse: collapse;
        }

        .categories-table th,
        .categories-table td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #333;
            color: #eee;
        }

        .categories-table th {
            background: #292929;
            color: #bd984e;
        }

        .status-active {
            color: #398052;
            font-weight: bold;
        }

        .status-inactive {
            color: #b45353;
            font-weight: bold;
        }

        .edit-button {
            color: #3866a5;
            font-weight: bold;
        }

        .delete-button {
            color: #b45353;
            font-weight: bold;
            background: none;
            border: none;
            cursor: pointer;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #888;
        }

        @media(max-width: 700px) {
            .categories-card {
                overflow-x: auto;
                padding: 18px;
            }

            .categories-table {
                min-width: 650px;
            }
        }
    </style>

    <div class="categories-page">
        <div class="categories-container">

            <div class="categories-card">

                <h1 class="categories-title">
                    Gestion des catégories
                </h1>

                <p class="categories-description">
                    Ajoute, modifie et organise les catégories de ton marketplace.
                </p>

                @if(session('success'))
                    <div style="background:#17351f;color:#b8e3c2;padding:12px;border-radius:7px;margin-bottom:20px;">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div style="background:#421f1f;color:#ffc9c9;padding:12px;border-radius:7px;margin-bottom:20px;">
                        {{ session('error') }}
                    </div>
                @endif

                <a href="{{ route('admin.categories.create') }}" class="add-button">
                    + Ajouter une catégorie
                </a>

                <table class="categories-table">

                    <thead>
                        <tr>
                            <th>Catégorie</th>
                            <th>Produits et usages</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($categories as $categorie)

                            <tr>
                                <td>
                                    <strong>{{ $categorie->nom }}</strong>
                                    <div style="font-size:12px;color:#aaa;margin-top:4px;">
                                        {{ $categorie->parent?->nom ?? 'Catégorie principale' }}
                                    </div>
                                </td>

                                <td>
                                    {{ $categorie->produits_count }} produit(s)
                                    · {{ $categorie->boutiques_count }} spécialité(s) boutique
                                    · {{ $categorie->demandes_commercant_count }} demande(s)
                                </td>

                                <td>
                                    @if($categorie->active)
                                        <span class="status-active">Active</span>
                                    @else
                                        <span class="status-inactive">Inactive</span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('admin.categories.edit', $categorie) }}"
                                       class="edit-button">
                                        Modifier
                                    </a>

                                    @if($categorie->produits_count === 0 && $categorie->boutiques_count === 0
                                        && $categorie->demandes_commercant_count === 0 && $categorie->sousCategories->isEmpty())
                                    <form action="{{ route('admin.categories.destroy', $categorie) }}"
                                          method="POST"
                                          style="display:inline;margin-left:12px;"
                                          onsubmit="return confirm('Voulez-vous vraiment supprimer cette catégorie ?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="delete-button">
                                            Supprimer
                                        </button>
                                    </form>
                                    @else
                                        <span style="display:inline-block;margin-left:12px;color:#888;" title="Catégorie liée à des données existantes">Utilisée</span>
                                    @endif
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="4" class="empty-message">
                                    Aucune catégorie pour le moment.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</x-app-layout>
