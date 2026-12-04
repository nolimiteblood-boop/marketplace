
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            ✏️ Modifier une catégorie
        </h2>
    </x-slot>

    <style>
        .category-page {
            background: #111;
            min-height: 80vh;
            padding: 35px 20px;
        }

        .category-container {
            max-width: 750px;
            margin: auto;
        }

        .category-card {
            background: #1c1c1c;
            padding: 30px;
            border-radius: 13px;
            box-shadow: 0 4px 18px #00000044;
        }

        .category-title {
            font-size: 24px;
            font-weight: bold;
            color: #fff;
            margin-bottom: 8px;
        }

        .category-description {
            color: #aaa;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            color: #bd984e;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #444;
            border-radius: 7px;
            background: #111;
            color: #fff;
        }

        .error-message {
            color: #b45353;
            font-size: 13px;
            margin-top: 5px;
        }

        .form-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .save-button,
        .back-button {
            padding: 12px 20px;
            border-radius: 7px;
            color: white;
            font-weight: bold;
        }

        .save-button {
            background: #bd984e;
            color: #111;
            border: none;
            cursor: pointer;
        }

        .back-button {
            background: #333;
        }
    </style>

    <div class="category-page">
        <div class="category-container">

            <div class="category-card">

                <h1 class="category-title">
                    Modifier une catégorie
                </h1>

                <p class="category-description">
                    Modifie les informations de cette catégorie.
                </p>

                <form action="{{ route('admin.categories.update', $categorie) }}" method="POST">

                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="nom">Nom de la catégorie</label>

                        <input
                            type="text"
                            id="nom"
                            name="nom"
                            value="{{ old('nom', $categorie->nom) }}"
                            required
                        >

                        @error('nom')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="parent_id">Catégorie parente</label>
                        <select id="parent_id" name="parent_id">
                            <option value="">Catégorie principale</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}"
                                    @selected((string) old('parent_id', $categorie->parent_id) === (string) $parent->id)>
                                    {{ $parent->nom }}
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="error-message">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                        >{{ old('description', $categorie->description) }}</textarea>

                        @error('description')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="active">Statut de la catégorie</label>

                        <select id="active" name="active" required>

                            <option value="1"
                                {{ old('active', (string) $categorie->active) == '1' ? 'selected' : '' }}>
                                Active
                            </option>

                            <option value="0"
                                {{ old('active', (string) $categorie->active) == '0' ? 'selected' : '' }}>
                                Inactive
                            </option>

                        </select>

                        @error('active')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-buttons">

                        <button type="submit" class="save-button">
                            Enregistrer les modifications
                        </button>

                        <a href="{{ route('admin.categories.index') }}" class="back-button">
                            Retour
                        </a>

                    </div>

                </form>

            </div>
        </div>
    </div>

</x-app-layout>
