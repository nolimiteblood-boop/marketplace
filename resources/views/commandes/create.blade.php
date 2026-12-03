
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

                <form action="{{ route('commandes.store') }}" method="POST">
                    @csrf

                    <div class="mb-5">
                        <label for="nom_complet" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Nom complet
                        </label>

                        <input
                            type="text"
                            id="nom_complet"
                            name="nom_complet"
                            value="{{ old('nom_complet') }}"
                            placeholder="Exemple : Jean Dupont"
                            required
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                        >
                    </div>

                    <div class="mb-5">
                        <label for="telephone" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Numéro de téléphone
                        </label>

                        <input
                            type="tel"
                            id="telephone"
                            name="telephone"
                            value="{{ old('telephone') }}"
                            placeholder="Exemple : 0696 00 00 00"
                            required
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
                            value="{{ old('adresse') }}"
                            placeholder="Numéro et nom de rue"
                            required
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                        >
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
                                value="{{ old('code_postal') }}"
                                placeholder="Exemple : 97200"
                                required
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
                                value="{{ old('ville') }}"
                                placeholder="Exemple : Fort-de-France"
                                required
                                class="w-full rounded-xl focus:ring-2"
                                style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                            >
                        </div>
                    </div>

                    <div class="mb-6">
                        <label for="pays" class="block font-semibold mb-2"
                               style="color: #ffffff;">
                            Pays
                        </label>

                        <input
                            type="text"
                            id="pays"
                            name="pays"
                            value="{{ old('pays', 'France') }}"
                            required
                            class="w-full rounded-xl focus:ring-2"
                            style="background: #111111; color: #ffffff; border: 1px solid #555555; --tw-ring-color: #bd984e;"
                        >
                    </div>

                    <div class="rounded-xl p-4 mb-6"
                         style="background: #252525; border: 1px solid #444444;">
                        <p class="text-sm" style="color: #bd984e;">
                            🔒 Vérifie bien ton adresse et ton numéro de téléphone avant de confirmer ta commande.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="w-full px-6 py-4 rounded-xl font-bold text-base transition"
                        style="background: #bd984e; color: #111111;">
                        Confirmer ma commande →
                    </button>
                </form>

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
