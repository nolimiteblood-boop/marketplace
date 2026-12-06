
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color: #bd984e;">
            🚚 Adresse de livraison
        </h2>
    </x-slot>

    <div class="py-12 px-4" style="background: #111111; min-height: 80vh;">
        <div class="max-w-3xl mx-auto">

            <div class="rounded-2xl shadow-xl p-6 sm:p-8"
                 style="background: #1c1c1c; border: 1px solid #333333;">

                <div class="text-center mb-8">
                    <div class="text-5xl mb-3">📦</div>

                    <h1 class="text-2xl font-bold" style="color: #ffffff;">
                        Où souhaites-tu recevoir ta commande ?
                    </h1>

                    <p class="mt-2" style="color: #aaaaaa;">
                        Renseigne tes coordonnées pour organiser la livraison.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="p-4 mb-5 rounded-xl"
                         style="background: #481f1f; color: #ffaaaa;">
                        <strong>Attention, vérifie les informations suivantes :</strong>

                        <ul class="list-disc ml-5 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('error'))
                    <div class="p-4 mb-5 rounded-xl"
                         style="background: #481f1f; color: #ffaaaa;">
                        {{ session('error') }}
                    </div>
                @endif
                <form id="checkout-form" action="{{ route('commandes.store') }}" method="POST"
                      data-quote-url="{{ route('commandes.quote') }}">
                    @csrf

                    <section class="mb-8 rounded-xl p-5" style="background:#252525;border:1px solid #444;">
                        <h2 class="text-lg font-bold" style="color:#bd984e;">Récapitulatif</h2>
                        <div class="mt-4 space-y-3">
                            @foreach($articles as $article)
                                <div class="flex justify-between gap-4 text-sm">
                                    <span style="color:#fff;">{{ $article['produit']->nom }} × {{ $article['quantite'] }}</span>
                                    <span class="whitespace-nowrap" style="color:#bd984e;">
                                        {{ number_format($article['sous_total'], 2, ',', ' ') }} €
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 flex justify-between border-t border-gray-600 pt-4 font-bold">
                            <span style="color:#fff;">Sous-total produits</span>
                            <span style="color:#bd984e;">{{ number_format($sousTotal, 2, ',', ' ') }} €</span>
                        </div>
                        <p class="mt-2 text-sm" style="color:#aaa;">Les frais de livraison seront ajoutés après calcul du devis.</p>
                    </section>

                    <h2 class="mb-4 text-lg font-bold" style="color:#bd984e;">Coordonnées du client</h2>
                    <div class="mb-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="first_name" class="mb-2 block font-semibold" style="color:#ffffff;">Prénom</label>
                            <input id="first_name" name="first_name" value="{{ old('first_name', $coordonnees['first_name'] ?? '') }}"
                                   autocomplete="given-name" required class="w-full rounded-xl">
                        </div>
                        <div>
                            <label for="last_name" class="mb-2 block font-semibold" style="color:#ffffff;">Nom</label>
                            <input id="last_name" name="last_name" value="{{ old('last_name', $coordonnees['last_name'] ?? '') }}"
                                   autocomplete="family-name" required class="w-full rounded-xl">
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="email" class="mb-2 block font-semibold" style="color:#ffffff;">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $coordonnees['email'] ?? '') }}"
                               autocomplete="email" required class="w-full rounded-xl">
                    </div>

                    @guest
                        <fieldset class="mb-6 rounded-xl border border-gray-700 p-4">
                            <label for="create_account" class="flex items-center gap-3 font-semibold" style="color:#fff;">
                                <input id="create_account" name="create_account" type="checkbox" value="1"
                                       @checked(old('create_account')) class="rounded">
                                Créer un compte facultatif pendant la commande
                            </label>
                            <div id="account-password-fields" class="mt-4 hidden space-y-4">
                                <div>
                                    <label for="password" class="mb-2 block text-sm">Mot de passe (8 caractères minimum)</label>
                                    <input id="password" name="password" type="password" autocomplete="new-password" class="w-full rounded-xl">
                                </div>
                                <div>
                                    <label for="password_confirmation" class="mb-2 block text-sm">Confirmer le mot de passe</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password"
                                           autocomplete="new-password" class="w-full rounded-xl">
                                </div>
                            </div>
                        </fieldset>
                    @endguest

                    <h2 class="mb-4 text-lg font-bold" style="color:#bd984e;">Adresse de livraison</h2>

                    <div class="mb-5">
                        <label for="telephone" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Numéro de téléphone
                        </label>

                        <input
                            type="tel"
                            id="telephone"
                            name="telephone"
                            value="{{ old('telephone', $coordonnees['telephone'] ?? '') }}"
                            placeholder="Exemple : 0696 00 00 00"
                            required
                            autocomplete="tel"
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                        >
                    </div>

                    <div class="mb-5">
                        <label for="adresse" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Adresse complète
                        </label>

                        <input
                            type="text"
                            id="adresse"
                            name="adresse"
                            value="{{ old('adresse', $coordonnees['adresse'] ?? '') }}"
                            placeholder="Numéro et nom de rue"
                            required
                            autocomplete="address-line1"
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                        >
                    </div>

                    <div class="mb-5">
                        <label for="complement_adresse" class="block font-semibold mb-2" style="color:#ffffff;">
                            Complément d'adresse (facultatif)
                        </label>
                        <input type="text" id="complement_adresse" name="complement_adresse"
                               value="{{ old('complement_adresse', $coordonnees['complement_adresse'] ?? '') }}"
                               autocomplete="address-line2" maxlength="255" class="w-full rounded-xl"
                               style="background:#111111;color:#ffffff;border:1px solid #555555;--tw-ring-color:#bd984e;">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-5">
                        <div>
                            <label for="code_postal" class="block font-semibold mb-2"
                                   style="color: #ffffff;">
                                Code postal
                            </label>

                            <input
                                type="text"
                                id="code_postal"
                                name="code_postal"
                                value="{{ old('code_postal', $coordonnees['code_postal'] ?? '') }}"
                                placeholder="Exemple : 97200"
                                required
                                autocomplete="postal-code"
                                class="w-full rounded-xl focus:ring-2"
                                style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                            >
                        </div>

                        <div>
                            <label for="ville" class="block font-semibold mb-2"
                                   style="color: #ffffff;">
                                Ville
                            </label>

                            <input
                                type="text"
                                id="ville"
                                name="ville"
                                value="{{ old('ville', $coordonnees['ville'] ?? '') }}"
                                placeholder="Exemple : Fort-de-France"
                                required
                                autocomplete="address-level2"
                                class="w-full rounded-xl focus:ring-2"
                                style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                            >
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="destination_code" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Pays / destination de livraison
                        </label>

                        <select id="destination_code" name="destination_code" required
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;">
                            <option value="">Choisir une destination réellement configurée</option>
                            @foreach($destinations as $destination)
                                <option value="{{ $destination->code }}" @selected(old('destination_code', $coordonnees['destination_code'] ?? '') === $destination->code)>
                                    {{ $destination->name }} — {{ $destination->region }}
                                </option>
                            @endforeach
                        </select>
                        @if($destinations->isEmpty())
                            <p class="mt-2 text-sm" style="color:#f3d58b;">
                                Aucune destination n’est actuellement desservie. La Marketplace doit configurer un tarif manuel fiable avant de valider une commande.
                            </p>
                        @endif
                    </div>

                    <div class="mb-5">
                        <label for="delivery_mode" class="block font-semibold mb-2" style="color:#fff;">
                            Mode de livraison
                        </label>
                        <select id="delivery_mode" name="delivery_mode" required
                                class="w-full rounded-xl focus:ring-2"
                                style="background:#111;color:#fff;border:1px solid #555;--tw-ring-color:#bd984e;">
                            <option value="">Choisir un mode</option>
                            <option value="normal" @selected(old('delivery_mode') === 'normal')>Normale</option>
                            <option value="express" @selected(old('delivery_mode') === 'express')>Express — disponibilité vérifiée au devis</option>
                        </select>
                    </div>

                    <div class="rounded-xl p-4 mb-5" style="background:#252525;border:1px solid #444;">
                        <button id="quote-button" type="button" class="px-4 py-2 rounded-lg font-bold"
                                style="background:#bd984e;color:#111;">
                            Calculer le devis de livraison
                        </button>
                        <p id="quote-message" class="mt-3 text-sm" style="color:#ddd;" aria-live="polite">
                            Le prix de livraison sera confirmé par le serveur. Aucune commande ne sera créée avec un tarif absent.
                        </p>
                    </div>

                    <div class="rounded-xl p-4 mb-6"
                         style="background: #252525; border: 1px solid #444444;">
                        <p class="text-sm" style="color: #bd984e;">
                            🔒 Vérifie bien ton adresse et ton numéro de téléphone avant de confirmer ta commande.
                        </p>
                    </div>

                    <button id="submit-order" disabled
                        type="submit"
                        class="w-full px-6 py-4 rounded-xl font-bold text-base transition"
                        style="background: #555; color: #aaa;">
                        Confirmer ma commande →
                    </button>
                </form>

                <script>
                    (() => {
                        const form = document.getElementById('checkout-form');
                        const quoteButton = document.getElementById('quote-button');
                        const quoteMessage = document.getElementById('quote-message');
                        const submitButton = document.getElementById('submit-order');
                        let quoteKey = null;

                        const accountCheckbox = document.getElementById('create_account');
                        const accountPasswordFields = document.getElementById('account-password-fields');
                        if (accountCheckbox && accountPasswordFields) {
                            const updateAccountFields = () => {
                                accountPasswordFields.classList.toggle('hidden', !accountCheckbox.checked);
                                accountPasswordFields.querySelectorAll('input').forEach((input) => {
                                    input.required = accountCheckbox.checked;
                                });
                            };
                            accountCheckbox.addEventListener('change', updateAccountFields);
                            updateAccountFields();
                        }

                        const currentKey = () => [
                            form.elements.destination_code.value,
                            form.elements.delivery_mode.value,
                            form.elements.ville.value.trim().toLowerCase(),
                            form.elements.code_postal.value.trim().toLowerCase()
                        ].join('|');

                        const invalidateQuote = () => {
                            quoteKey = null;
                            submitButton.disabled = true;
                            submitButton.style.background = '#555';
                            submitButton.style.color = '#aaa';
                            quoteMessage.textContent = 'Le devis doit être recalculé après toute modification de destination, commune ou mode.';
                        };

                        ['destination_code', 'delivery_mode', 'ville', 'code_postal'].forEach((name) => {
                            form.elements[name].addEventListener('change', invalidateQuote);
                            form.elements[name].addEventListener('input', invalidateQuote);
                        });

                        quoteButton.addEventListener('click', async () => {
                            quoteButton.disabled = true;
                            quoteMessage.textContent = 'Calcul du devis…';
                            try {
                                const response = await fetch(form.dataset.quoteUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': form.elements._token.value
                                    },
                                    body: JSON.stringify({
                                        destination_code: form.elements.destination_code.value,
                                        delivery_mode: form.elements.delivery_mode.value,
                                        ville: form.elements.ville.value,
                                        code_postal: form.elements.code_postal.value
                                    })
                                });
                                const result = await response.json();
                                if (!response.ok) {
                                    throw new Error(Object.values(result.errors || {}).flat().join(' '));
                                }
                                const currency = result.currency.toUpperCase();
                                const formatAmount = (amount) => new Intl.NumberFormat(undefined, {
                                    style: 'currency',
                                    currency
                                }).format(Number(amount));
                                const deliveryLabel = result.manual_rate
                                    ? 'Tarif manuel Marketplace'
                                    : `Devis transporteur${result.carrier ? ` ${result.carrier}` : ''}`;
                                const deliveryDate = result.delivery_date
                                    ? ` · livraison estimée ${new Date(result.delivery_date).toLocaleDateString()}`
                                    : '';
                                quoteMessage.textContent =
                                    `${deliveryLabel} : ${formatAmount(result.delivery_fee)} · ` +
                                    `${result.service} · délai estimé ${result.minimum_days}–${result.maximum_days} jours${deliveryDate}. ` +
                                    `Sous-total produits ${formatAmount(result.items_subtotal)} · total ${formatAmount(result.total)}.`;
                                quoteKey = currentKey();
                                submitButton.disabled = false;
                                submitButton.style.background = '#bd984e';
                                submitButton.style.color = '#111';
                            } catch (error) {
                                invalidateQuote();
                                quoteMessage.textContent = error.message || 'Aucun devis disponible. Tarif à confirmer.';
                            } finally {
                                quoteButton.disabled = false;
                            }
                        });

                        form.addEventListener('submit', (event) => {
                            if (!quoteKey || quoteKey !== currentKey()) {
                                event.preventDefault();
                                invalidateQuote();
                            }
                        });
                    })();
                </script>

                <div class="text-center mt-6">
                    <a href="{{ route('panier.index') }}"
                       class="font-semibold"
                       style="color: #bd984e;">
                        ← Retour au panier
                    </a>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
