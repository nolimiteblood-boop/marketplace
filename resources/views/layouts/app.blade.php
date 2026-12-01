
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'MA MARKETPLACE') }}</title>

    <!-- Polices -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    <!-- Styles Laravel -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --ma-black: #111111;
            --ma-dark: #1c1c1c;
            --ma-gold: #bd984e;
            --ma-white: #ffffff;
            --ma-border: #353535;
        }

        html, body {
            background: var(--ma-black) !important;
            color: var(--ma-white);
            font-family: 'Figtree', sans-serif;
        }

        body {
            margin: 0;
        }

        .ma-site-shell {
            min-height: 100vh;
            background: var(--ma-black) !important;
            color: var(--ma-white);
        }

        .ma-page-header {
            background: var(--ma-black) !important;
            border-bottom: 1px solid var(--ma-border) !important;
            color: var(--ma-white) !important;
        }

        .ma-page-header * {
            color: var(--ma-white);
        }

        main {
            min-height: 70vh;
            background: var(--ma-black);
            color: var(--ma-white);
        }

        /* Surfaces et cartes */
        main .bg-white,
        main .card,
        main .dashboard-section,
        main .notification-item {
            background: var(--ma-dark) !important;
            color: var(--ma-white) !important;
            border-color: var(--ma-border) !important;
        }

        /* Textes */
        main h1,
        main h2,
        main h3,
        main h4,
        main h5,
        main label,
        main p,
        main li,
        main td,
        main th,
        main strong {
            color: var(--ma-white);
        }

        main .text-gray-500,
        main .text-gray-600,
        main .text-gray-700,
        main .text-gray-800,
        main .text-gray-900 {
            color: #d0d0d0 !important;
        }

        /* Liens */
        main a {
            transition: .2s ease;
        }

        main a:not(.dashboard-button):not([class*="bg-"]) {
            color: var(--ma-gold);
        }

        main a:hover {
            color: #e0bd79;
        }

        /* Champs de formulaire */
        main input,
        main select,
        main textarea {
            background: #222222 !important;
            color: white !important;
            border: 1px solid #444444 !important;
        }

        main input::placeholder,
        main textarea::placeholder {
            color: #999999 !important;
        }

        main option {
            background: #222222;
            color: white;
        }

        /* Tableaux */
        main table {
            color: white;
            border-color: var(--ma-border);
        }

        main th,
        main td {
            border-color: var(--ma-border);
        }

        /* Séparateurs */
        main hr {
            border-color: var(--ma-border);
        }

        /* Pied de page */
        .ma-footer {
            background: #080808;
            color: white;
            border-top: 1px solid #333333;
            margin-top: 50px;
        }

        .ma-footer h2 {
            color: var(--ma-gold);
            font-family: Georgia, serif;
            letter-spacing: 2px;
        }

        .ma-footer p {
            color: #bdbdbd;
        }

        .ma-footer .copyright {
            color: #777777;
            font-size: 11px;
            margin-top: 20px;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body>

    <div class="ma-site-shell">

        <!-- Navigation -->
        @include('layouts.navigation')

        <!-- En-tête -->
        @isset($header)
            <header class="ma-page-header">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <!-- Contenu -->
        <main>
            {{ $slot }}
        </main>

        <!-- Pied de page -->
        <footer class="ma-footer">
            <div class="max-w-7xl mx-auto px-6 py-10 text-center">

                <h2 class="text-xl font-bold mb-3">
                    MA MARKETPLACE
                </h2>

                <p class="text-sm">
                    Votre marketplace, vos commerces, vos envies.
                </p>

                <p class="copyright">
                    © {{ date('Y') }} MA MARKETPLACE. Tous droits réservés.
                </p>

            </div>
        </footer>

    </div>

</body>
</html>
