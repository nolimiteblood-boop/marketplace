<div class="champ">
    <label for="categorie_parent_id">Catégorie principale *</label>
    <select id="categorie_parent_id" name="categorie_parent_id" required>
        <option value="">Choisir une catégorie</option>
        @foreach($categories as $categorie)
            <option value="{{ $categorie->id }}"
                @selected((string) $selectedParentId === (string) $categorie->id)>
                {{ $categorie->nom }}
            </option>
        @endforeach
    </select>
    @error('categorie_parent_id')<p class="erreur">{{ $message }}</p>@enderror
</div>

<div class="champ">
    <label for="categorie_id">Sous-catégorie *</label>
    <select id="categorie_id" name="categorie_id" required
            data-endpoint="{{ url('/commercant/categories') }}"
            data-selected-child="{{ $selectedChildId }}"
            disabled>
        <option value="">Choisir d’abord une catégorie principale</option>
    </select>
    <p class="aide">La sous-catégorie proposée dépend de la catégorie principale.</p>
    @error('categorie_id')<p class="erreur">{{ $message }}</p>@enderror
</div>

<script>
    (() => {
        const parentSelect = document.getElementById('categorie_parent_id');
        const childSelect = document.getElementById('categorie_id');
        const endpoint = childSelect.dataset.endpoint;

        async function chargerSousCategories() {
            const parentId = parentSelect.value;
            childSelect.replaceChildren(new Option(
                parentId ? 'Chargement…' : 'Choisir d’abord une catégorie principale',
                ''
            ));
            childSelect.disabled = true;

            if (!parentId) return;

            try {
                const response = await fetch(
                    `${endpoint}/${encodeURIComponent(parentId)}/sous-categories`,
                    { headers: { Accept: 'application/json' }, credentials: 'same-origin' }
                );

                if (!response.ok) {
                    throw new Error(`Erreur HTTP ${response.status}`);
                }

                const categories = await response.json();
                childSelect.replaceChildren(new Option('Choisir une sous-catégorie', ''));
                for (const categorie of categories) {
                    const option = new Option(categorie.nom, categorie.id);
                    if (String(categorie.id) === childSelect.dataset.selectedChild) option.selected = true;
                    childSelect.add(option);
                }
                childSelect.disabled = categories.length === 0;
                if (categories.length === 0) {
                    childSelect.replaceChildren(new Option('Aucune sous-catégorie active', ''));
                }
            } catch (error) {
                console.error('Échec du chargement des sous-catégories.', error);
                childSelect.replaceChildren(new Option('Impossible de charger les sous-catégories', ''));
            }
        }

        parentSelect.addEventListener('change', () => {
            childSelect.dataset.selectedChild = '';
            chargerSousCategories();
        });
        chargerSousCategories();
    })();
</script>
