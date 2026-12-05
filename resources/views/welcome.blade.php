
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LeGrandMarché</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html { scroll-behavior: smooth; }

        body {
            background: #111111;
            color: #ffffff;
            font-family: 'DM Sans', sans-serif;
        }

        a { text-decoration: none; }

        .page-wrapper {
            width: 100%;
            max-width: 1800px;
            margin: auto;
            padding: 35px 3.5%;
            background: #111111;
        }

        /* GRANDE BANNIÈRE AVEC TON IMAGE */

        .hero {
            position: relative;
            min-height: 700px;
            overflow: hidden;
            border: none;
            border-radius: 0;
            background:
                radial-gradient(ellipse at 76% 34%, rgba(189,152,78,.30), transparent 31%),
                linear-gradient(100deg, rgba(12,11,10,.97) 0%, rgba(12,11,10,.78) 44%, rgba(12,11,10,.32) 100%),
                linear-gradient(145deg, #171412 0%, #332817 55%, #111111 100%);
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 0 25px 55px rgba(0,0,0,.4);
        }

        /* NAVIGATION */

        .hero-nav {
            min-height: 105px;
            padding: 0 5%;
            display: grid;
            grid-template-columns: minmax(100px, 1fr) auto minmax(220px, 320px) minmax(100px, 1fr);
            align-items: center;
            gap: 20px;
            position: relative;
            z-index: 3;
            border-bottom: 1px solid rgba(255,255,255,.13);
        }

        .nav-left, .nav-right {
            display: flex;
            align-items: center;
            gap: 42px;
        }

        .nav-right { justify-content: flex-end; }

        .hero-nav a {
            color: rgba(255,255,255,.85);
            font-size: 13px;
            font-weight: 400;
            transition: .25s;
        }

        .hero-nav a:hover { color: #bd984e; }

        .brand {
            color: #bd984e !important;
            font-family: 'Playfair Display', serif;
            font-size: 35px !important;
            font-weight: 400;
            letter-spacing: 2px;
            white-space: nowrap;
        }

        .hero-search {
            display: flex;
            min-width: 0;
            height: 44px;
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 999px;
            background: rgba(22,22,22,.86);
            overflow: hidden;
        }

        .hero-search input {
            flex: 1;
            min-width: 0;
            padding: 0 16px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #ffffff;
            font: inherit;
            font-size: 12px;
        }

        .hero-search input::placeholder { color: #afafaf; }

        .hero-search button {
            width: 48px;
            border: 0;
            background: #bd984e;
            color: #111111;
            font-size: 20px;
            cursor: pointer;
            transition: .2s;
        }

        .hero-search button:hover { background: #d6b36a; }

        /* TEXTE PRINCIPAL */

        .hero-content {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 70px 5% 110px;
            position: relative;
            z-index: 2;
        }

        .hero-text { max-width: 690px; }

        .hero-kicker {
            color: #bd984e;
            text-transform: uppercase;
            letter-spacing: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .hero-content h1 {
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            font-size: clamp(48px, 5.2vw, 78px);
            line-height: 1.13;
            letter-spacing: -3px;
            margin-bottom: 28px;
            color: #ffffff;
        }

        .hero-content h1 span { color: #bd984e; }

        .hero-description {
            max-width: 510px;
            color: rgba(255,255,255,.82);
            font-size: 17px;
            line-height: 1.85;
            margin-bottom: 38px;
        }

        .hero-button {
            display: inline-flex;
            align-items: center;
            gap: 28px;
            padding: 18px 27px;
            background: #bd984e;
            color: #111111;
            border: 1px solid #bd984e;
            font-size: 13px;
            font-weight: 700;
            border-radius: 5px;
            transition: .3s;
        }

        .hero-button:hover {
            background: #ffffff;
            border-color: #ffffff;
            color: #111111;
            transform: translateY(-3px);
        }

        .hero-button span { font-size: 20px; }

        .hero-bottom {
            position: absolute;
            bottom: 35px;
            left: 5%;
            color: rgba(255,255,255,.65);
            font-size: 10px;
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .carousel-section {
            max-width: 1450px;
            margin: auto;
            padding: 38px 2%;
        }

        .carousel-header {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 20px;
        }

        .carousel-title {
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: clamp(26px, 3vw, 36px);
            font-weight: 400;
        }

        .carousel-description {
            color: #b7b7b7;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 8px;
        }

        .carousel-controls {
            display: flex;
            flex-shrink: 0;
            gap: 9px;
        }

        .carousel-control {
            width: 42px;
            height: 42px;
            border: 1px solid #bd984e;
            border-radius: 50%;
            background: #1c1c1c;
            color: #bd984e;
            cursor: pointer;
            font-size: 20px;
        }

        .carousel-control:hover:not(:disabled) {
            background: #bd984e;
            color: #111111;
        }

        .carousel-control:focus-visible,
        .carousel-track:focus-visible,
        .carousel-product-link:focus-visible,
        .promotion-link:focus-visible {
            outline: 3px solid #d6b36a;
            outline-offset: 3px;
        }

        .carousel-control:disabled {
            cursor: default;
            opacity: .4;
        }

        .carousel-track {
            display: flex;
            gap: 16px;
            overflow-x: auto;
            overscroll-behavior-inline: contain;
            padding: 7px 3px 17px;
            scroll-snap-type: x mandatory;
            scrollbar-color: #bd984e #1c1c1c;
            scrollbar-width: thin;
        }

        .best-seller-slide,
        .promotion-slide {
            flex: 0 0 min(78vw, 270px);
            overflow: hidden;
            border: 1px solid #333333;
            border-radius: 8px;
            background: #202020;
            scroll-snap-align: start;
        }

        .carousel-product-link {
            display: flex;
            height: 100%;
            flex-direction: column;
            color: #ffffff;
        }

        .carousel-product-image,
        .promotion-image {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            background: #252525;
        }

        .carousel-product-image-placeholder {
            display: grid;
            width: 100%;
            aspect-ratio: 4 / 3;
            place-items: center;
            background: #252525;
            color: #bd984e;
            font-size: 42px;
        }

        .carousel-product-info {
            display: grid;
            gap: 8px;
            padding: 16px;
        }

        .carousel-product-rank,
        .carousel-product-sales {
            color: #bd984e;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .carousel-product-name {
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            font-weight: 500;
        }

        .carousel-product-shop {
            color: #aaaaaa;
            font-size: 12px;
        }

        .carousel-product-price {
            color: #bd984e;
            font-size: 17px;
            font-weight: 700;
        }

        .promotion-slide {
            flex-basis: min(85vw, 520px);
        }

        .promotion-link {
            display: block;
            height: 100%;
            color: #ffffff;
        }

        .promotion-image {
            aspect-ratio: 16 / 8;
        }

        .promotion-copy {
            display: block;
            padding: 16px 18px;
            color: #ffffff;
            font-size: 14px;
            line-height: 1.6;
        }

        .carousel-empty {
            padding: 18px;
            border: 1px solid #333333;
            border-radius: 8px;
            background: #1c1c1c;
            color: #b7b7b7;
            font-size: 13px;
            line-height: 1.7;
        }

        /* BOUTIQUES */

        .shops-section {
            padding: 48px 2% 20px;
        }

        .shops-heading {
            text-align: center;
            margin-bottom: 25px;
        }

        .shops-label {
            color: #bd984e;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .shops-title {
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: 29px;
            font-weight: 400;
        }

        .shops-list {
            display: flex;
            align-items: center;
            gap: 13px;
            overflow-x: auto;
            padding: 8px 3px 18px;
            scrollbar-width: thin;
            scrollbar-color: #bd984e #1c1c1c;
        }

        .shop-pill {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 11px;
            padding: 14px 23px;
            border: 1px solid #444444;
            border-radius: 30px;
            color: #eeeeee;
            background: #1c1c1c;
            font-size: 12px;
            font-weight: 600;
            transition: .3s;
            white-space: nowrap;
        }

        .shop-pill:hover {
            color: #111111;
            background: #bd984e;
            border-color: #bd984e;
            transform: translateY(-3px);
        }

        .shop-icon {
            color: #bd984e;
            font-size: 16px;
            transition: .3s;
        }

        .shop-logo-image {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border: 1px solid #444444;
            border-radius: 50%;
            object-fit: cover;
        }

        .shop-pill:hover .shop-icon {
            color: #111111;
        }

        .shop-count {
            color: #999999;
            font-size: 10px;
            font-weight: 400;
        }

        .shop-pill:hover .shop-count {
            color: #333333;
        }

        .no-shops {
            text-align: center;
            color: #999999;
            font-size: 13px;
            padding: 15px;
        }

        /* INTRODUCTION */

        .intro {
            text-align: center;
            padding: 75px 20px 65px;
        }

        .intro-label {
            color: #bd984e;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .intro h2, .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(34px, 4vw, 48px);
            font-weight: 400;
            color: #ffffff;
        }

        .intro p {
            color: #b7b7b7;
            font-size: 14px;
            line-height: 1.8;
            margin-top: 17px;
        }

        /* PRODUITS */

        .products-section {
            max-width: 1450px;
            margin: auto;
            padding: 35px 2% 100px;
        }

        .section-top {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 25px;
            margin-bottom: 38px;
        }

        .section-label {
            color: #bd984e;
            font-size: 10px;
            letter-spacing: 3px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 13px;
        }

        .section-subtitle {
            color: #b7b7b7;
            font-size: 13px;
            margin-top: 12px;
        }

        .search-form {
            display: flex;
            width: min(390px, 100%);
            border-bottom: 1px solid #bd984e;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: #ffffff;
            padding: 13px 5px;
            font-family: inherit;
            font-size: 13px;
        }

        .search-form input::placeholder { color: #999999; }

        .search-form button {
            border: 0;
            background: transparent;
            cursor: pointer;
            color: #bd984e;
            font-weight: 700;
            padding: 0 10px;
        }

        .category-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 14px;
            margin: 30px 0 38px;
        }

        .category-group {
            padding: 16px;
            border: 1px solid #333333;
            border-radius: 11px;
            background: #1c1c1c;
        }

        .category-parent-link {
            display: block;
            margin-bottom: 12px;
            color: #bd984e;
            font-size: 13px;
            font-weight: 700;
        }

        .category-all,
        .category-subpill {
            display: inline-block;
            margin: 4px 4px 0 0;
            padding: 6px 9px;
            border: 1px solid #3b3b3b;
            border-radius: 999px;
            color: #ddd;
            font-size: 11px;
            transition: .2s;
        }

        .category-all {
            margin-bottom: 12px;
            border-color: #bd984e;
        }

        .category-all.active,
        .category-subpill.active,
        .category-subpill:hover,
        .category-parent-link.active {
            color: #bd984e;
        }

        .category-subpill:hover,
        .category-all:hover {
            border-color: #bd984e;
        }

        @media (max-width: 600px) {
            .category-list { grid-template-columns: 1fr; }
        }

        .category-pill {
            display: flex;
            flex: 0 0 145px;
            min-height: 118px;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: 10px;
            border: 1px solid #333333;
            border-radius: 11px;
            color: #dddddd;
            background: #202020;
            padding: 15px 17px;
            font-size: 11px;
            transition: .25s;
        }

        .category-pill::before {
            content: "✦";
            color: #bd984e;
            font-size: 21px;
        }

        .category-pill:hover,
        .category-pill.active {
            background: #bd984e;
            border-color: #bd984e;
            color: #111111;
        }

        .category-pill:hover::before,
        .category-pill.active::before {
            color: #111111;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 25px;
        }

        .product-card {
            background: #202020;
            border: 1px solid #303030;
            overflow: hidden;
            border-radius: 7px;
            transition: .3s;
        }

        .product-card:hover {
            transform: translateY(-6px);
            border-color: #bd984e;
            box-shadow: 0 18px 40px rgba(0,0,0,.4);
        }

        .product-image-wrap {
            height: 290px;
            overflow: hidden;
            background: #252525;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .6s;
        }

        .product-card:hover .product-image {
            transform: scale(1.05);
        }

        .product-placeholder {
            height: 100%;
            display: grid;
            place-items: center;
            color: #bd984e;
            font-size: 45px;
        }

        .product-info { padding: 21px; }

        .product-category {
            color: #bd984e;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 11px;
        }

        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 500;
            color: #ffffff;
            margin-bottom: 10px;
        }

        .product-description {
            color: #b7b7b7;
            font-size: 12px;
            line-height: 1.7;
            min-height: 40px;
            margin-bottom: 15px;
        }

        .product-price {
            color: #bd984e;
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .product-shop {
            color: #aaaaaa;
            font-size: 11px;
            margin-bottom: 18px;
        }

        .product-link,
        .product-add,
        .product-login {
            display: block;
            width: 100%;
            text-align: center;
            padding: 13px 10px;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-radius: 5px;
            cursor: pointer;
            transition: .25s;
        }

        .product-link {
            color: #bd984e;
            border: 1px solid #bd984e;
            margin-bottom: 9px;
        }

        .product-link:hover {
            background: #bd984e;
            color: #111111;
        }

        .product-add,
        .product-login {
            background: #bd984e;
            color: #111111;
            border: 1px solid #bd984e;
        }

        .product-add:hover,
        .product-login:hover {
            background: #ffffff;
            border-color: #ffffff;
            color: #111111;
        }

        .product-add:disabled {
            background: #444444;
            border-color: #444444;
            color: #aaaaaa;
            cursor: not-allowed;
        }

        /* MESSAGES */

        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            background: #202b21;
            border: 1px solid #3c7042;
            color: #a9e3af;
            font-size: 13px;
            border-radius: 5px;
        }

        .alert.error {
            background: #301c1c;
            border-color: #713c3c;
            color: #ffaaaa;
        }

        .empty-state {
            text-align: center;
            padding: 65px 20px;
            background: #1c1c1c;
            border: 1px solid #333333;
            border-radius: 7px;
        }

        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            color: #ffffff;
            margin-bottom: 12px;
        }

        .empty-state p {
            color: #b7b7b7;
            font-size: 13px;
        }

        /* PIED DE PAGE */

        .site-footer {
            background: #1c1c1c;
            border: 1px solid #333333;
            color: white;
            padding: 55px 6% 30px;
            text-align: center;
            border-radius: 9px;
        }

        .footer-brand {
            font-family: 'Playfair Display', serif;
            color: #bd984e;
            font-size: 29px;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        .site-footer p {
            color: #b7b7b7;
            font-size: 12px;
            line-height: 1.8;
        }

        .footer-bottom {
            border-top: 1px solid #ffffff20;
            margin-top: 30px;
            padding-top: 20px;
            color: #888888;
            font-size: 10px;
        }

        /* TABLETTE ET MOBILE */

        @media (max-width: 1000px) {
            .products-grid { grid-template-columns: repeat(3, 1fr); }
            .hero { min-height: 720px; }
            .nav-left, .nav-right { gap: 18px; }
            .hero-nav {
                grid-template-columns: minmax(0, 1fr) auto minmax(180px, 220px) minmax(0, 1fr);
                gap: 12px;
            }
            .nav-left, .nav-right { gap: 12px; }
            .hero-nav a { font-size: 11px; }
        }

        @media (max-width: 800px) and (min-width: 701px) {
            .hero-nav {
                grid-template-columns: auto minmax(160px, 1fr) auto;
            }

            .nav-left { display: none; }

            .hero-search {
                grid-column: 2;
                grid-row: 1;
            }

            .nav-right { grid-column: 3; }
        }

        @media (max-width: 700px) {
            .page-wrapper { padding: 15px; }

            .hero {
                min-height: 690px;
                border: none;
                border-radius: 0;
                background-position: 62% center;
            }

            .hero-nav {
                min-height: 85px;
                grid-template-columns: 1fr auto;
                padding: 15px 18px;
            }

            .brand {
                font-size: 23px !important;
                grid-column: 1;
            }

            .nav-left { display: none; }

            .nav-right {
                gap: 14px;
                grid-column: 2;
            }

            .nav-right a { font-size: 10px; }
            .nav-right a[href="#categories"] { display: none; }

            .hero-search {
                grid-column: 1 / -1;
                grid-row: 2;
                width: 100%;
            }

            .hero-content {
                padding: 95px 22px 110px;
                background: linear-gradient(90deg, rgba(15,13,12,.7), transparent);
            }

            .hero-content h1 {
                font-size: 43px;
                letter-spacing: -1.5px;
            }

            .hero-description { font-size: 14px; }

            .shops-section { padding: 35px 0 10px; }
            .shops-title { font-size: 25px; }
            .shop-pill { padding: 12px 17px; }
            .carousel-section { padding: 32px 0; }
            .carousel-header { align-items: flex-start; }
            .carousel-control { width: 38px; height: 38px; }
            .best-seller-slide { flex-basis: min(76vw, 270px); }
            .promotion-slide { flex-basis: min(86vw, 480px); }

            .section-top {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-form { width: 100%; }

            .products-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .product-image-wrap { height: 190px; }
            .product-info { padding: 13px; }
            .product-name { font-size: 17px; }
            .product-description { font-size: 11px; }
            .product-price { font-size: 17px; }

            .intro { padding: 65px 15px 40px; }
            .products-section { padding: 25px 1% 65px; }
        }

        @media (max-width: 480px) {
            .hero-nav {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
                padding: 14px 12px;
            }

            .brand {
                grid-column: 1;
                grid-row: 1;
                font-size: 21px !important;
                letter-spacing: 1px;
            }

            .nav-right {
                grid-column: 1;
                grid-row: 2;
                justify-content: flex-start;
                gap: 18px;
            }

            .hero-search {
                grid-column: 1;
                grid-row: 3;
            }
        }

        @media (max-width: 390px) {
            .products-grid { grid-template-columns: 1fr; }
            .product-image-wrap { height: 260px; }
        }

        .page-wrapper {
            padding: 0 0 35px;
        }

        .home-header {
            position: relative;
            z-index: 2;
            background: #111111;
            border-bottom: 1px solid #333333;
        }

        .home-header-inner {
            display: grid;
            max-width: 1450px;
            margin: auto;
            padding: 17px 4% 0;
            grid-template-columns: minmax(170px, 1fr) minmax(220px, 400px) auto;
            align-items: center;
            gap: 20px;
        }

        .home-brand {
            color: #bd984e;
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .home-search {
            display: flex;
            min-width: 0;
            height: 42px;
            border: 1px solid #444444;
            border-radius: 999px;
            background: #202020;
            overflow: hidden;
        }

        .home-search input {
            flex: 1;
            min-width: 0;
            padding: 0 15px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #ffffff;
            font: inherit;
            font-size: 12px;
        }

        .home-search input::placeholder { color: #b7b7b7; }

        .home-search button {
            width: 46px;
            border: 0;
            background: #bd984e;
            color: #111111;
            font-size: 20px;
            cursor: pointer;
        }

        .home-header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 16px;
        }

        .home-action {
            position: relative;
            display: inline-flex;
            min-width: 48px;
            align-items: center;
            justify-content: center;
            gap: 5px;
            color: #eeeeee;
            font-size: 11px;
            white-space: nowrap;
        }

        .home-action:hover,
        .home-nav a:hover { color: #d6b36a; }

        .home-action svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            color: #bd984e;
        }

        .home-action-count {
            position: absolute;
            top: -8px;
            left: 28px;
            display: grid;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            place-items: center;
            border-radius: 999px;
            background: #bd984e;
            color: #111111;
            font-size: 10px;
            font-weight: 700;
        }

        .home-nav {
            display: flex;
            max-width: 1450px;
            margin: auto;
            padding: 16px 4%;
            align-items: center;
            gap: 25px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .home-nav::-webkit-scrollbar { display: none; }

        .home-nav a {
            flex: 0 0 auto;
            color: #dddddd;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .home-header a:focus-visible,
        .home-search button:focus-visible,
        .promo-carousel:focus-visible,
        .promo-control:focus-visible,
        .promo-dot:focus-visible,
        .promo-cta:focus-visible {
            outline: 3px solid #d6b36a;
            outline-offset: 4px;
        }

        .promo-hero {
            position: relative;
            min-height: clamp(450px, 47vw, 650px);
            overflow: hidden;
            background:
                radial-gradient(ellipse at 78% 45%, rgba(189, 152, 78, .35), transparent 35%),
                linear-gradient(115deg, #12100e, #332817 70%, #15120f);
            color: #ffffff;
        }

        .promo-carousel,
        .promo-slide {
            position: absolute;
            inset: 0;
        }

        .promo-slide[hidden] { display: none; }

        .promo-slide::after {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(10, 9, 8, .88) 0%, rgba(10, 9, 8, .68) 43%, rgba(10, 9, 8, .12) 100%);
            content: "";
            pointer-events: none;
        }

        .promo-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .promo-copy {
            position: relative;
            z-index: 1;
            display: flex;
            width: min(670px, 82%);
            height: 100%;
            padding: 55px 7%;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
        }

        .promo-kicker {
            margin-bottom: 22px;
            color: #e0bd78;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .promo-title {
            margin: 0 0 28px;
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: clamp(36px, 5vw, 68px);
            font-weight: 500;
            line-height: 1.12;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .promo-cta {
            display: inline-flex;
            min-height: 50px;
            padding: 0 22px;
            align-items: center;
            gap: 18px;
            background: #bd984e;
            color: #111111;
            font-size: 12px;
            font-weight: 700;
            transition: background .2s ease;
        }

        .promo-cta:hover {
            background: #d6b36a;
            color: #111111;
        }

        .promo-cta span { font-size: 18px; }

        .promo-controls {
            position: absolute;
            z-index: 2;
            right: max(4%, calc((100% - 1450px) / 2));
            bottom: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .promo-control,
        .promo-dot {
            display: grid;
            width: 42px;
            height: 42px;
            padding: 0;
            place-items: center;
            border: 1px solid #d6b36a;
            border-radius: 50%;
            background: #111111cc;
            color: #f0d08a;
            cursor: pointer;
        }

        .promo-control { font-size: 21px; }

        .promo-dots {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .promo-dot {
            width: 30px;
            height: 42px;
            border-color: transparent;
            background: transparent;
        }

        .promo-dot::before {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #ffffff99;
            content: "";
        }

        .promo-dot[aria-current="true"]::before {
            width: 23px;
            border-radius: 9px;
            background: #d6b36a;
        }

        .promo-fallback {
            display: flex;
            min-height: inherit;
            padding: 55px 7%;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            background: linear-gradient(105deg, rgba(10, 9, 8, .35), transparent);
        }

        .promo-fallback h1 {
            max-width: 700px;
            margin: 0 0 20px;
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: clamp(38px, 5vw, 68px);
            font-weight: 500;
            line-height: 1.12;
        }

        .promo-fallback p {
            max-width: 510px;
            margin-bottom: 28px;
            color: #eeeeee;
            font-size: 15px;
            line-height: 1.7;
        }

        .home-reassurance {
            display: grid;
            max-width: 1450px;
            margin: 0 auto;
            padding: 24px 4%;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            border-bottom: 1px solid #333333;
        }

        .home-reassurance-item {
            display: flex;
            min-width: 0;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #eeeeee;
            font-size: 12px;
            text-align: center;
        }

        .home-reassurance-item svg {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            color: #bd984e;
        }

        .intro { scroll-margin-top: 20px; }
        .shops-section,
        .products-section { scroll-margin-top: 20px; }

        @media (max-width: 900px) {
            .home-header-inner {
                grid-template-columns: minmax(150px, 1fr) auto;
                gap: 14px;
            }

            .home-search {
                grid-column: 1 / -1;
                grid-row: 2;
            }

            .home-header-actions { gap: 10px; }
            .home-nav { padding-top: 13px; }
        }

        @media (max-width: 700px) {
            .page-wrapper { padding: 0 0 25px; }

            .home-header-inner {
                padding: 15px 18px 0;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 14px 8px;
            }

            .home-brand { font-size: 21px; }

            .home-header-actions { gap: 7px; }

            .home-action {
                min-width: 35px;
                flex-direction: column;
                gap: 2px;
                font-size: 9px;
            }

            .home-action svg {
                width: 19px;
                height: 19px;
            }

            .home-action-count {
                top: -5px;
                left: 21px;
                min-width: 15px;
                height: 15px;
                font-size: 9px;
            }

            .home-search {
                height: 40px;
                grid-column: 1 / -1;
                grid-row: 2;
            }

            .home-nav {
                padding: 13px 18px;
                gap: 20px;
            }

            .promo-hero { min-height: 520px; }

            .promo-slide::after {
                background: linear-gradient(90deg, rgba(10, 9, 8, .82), rgba(10, 9, 8, .34));
            }

            .promo-copy {
                width: 100%;
                padding: 45px 24px 105px;
            }

            .promo-title { font-size: clamp(34px, 10vw, 48px); }
            .promo-fallback { padding: 45px 24px; }
            .promo-controls { right: 18px; bottom: 18px; gap: 5px; }
            .promo-control { width: 38px; height: 38px; }
            .promo-dot { width: 27px; height: 38px; }

            .home-reassurance {
                padding: 20px 15px;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 18px 10px;
            }

            .home-reassurance-item {
                justify-content: flex-start;
                font-size: 11px;
                text-align: left;
            }
        }

        @media (max-width: 390px) {
            .home-header-inner { padding-right: 14px; padding-left: 14px; }
            .home-brand { font-size: 19px; }
            .home-action { min-width: 32px; }
            .home-action-count { left: 19px; }
            .promo-hero { min-height: 490px; }
            .promo-copy { padding-right: 18px; padding-left: 18px; }
            .promo-title { font-size: 34px; }
            .home-reassurance { padding-right: 12px; padding-left: 12px; }
        }
    </style>
</head>

<body>
<div class="page-wrapper">

    @php
        $nombreArticlesPanier = collect(session('panier', []))->sum('quantite');
    @endphp

    <header class="home-header">
        <div class="home-header-inner">
            <a href="{{ route('accueil') }}" class="home-brand">LeGrandMarché</a>

            <form action="{{ route('accueil') }}" method="GET" class="home-search">
                <input
                    type="search"
                    name="recherche"
                    value="{{ $recherche }}"
                    placeholder="Rechercher un produit..."
                    aria-label="Rechercher un produit"
                >
                @if($categorieId)
                    <input type="hidden" name="categorie" value="{{ $categorieId }}">
                @endif
                <button type="submit" aria-label="Lancer la recherche">⌕</button>
            </form>

            <nav class="home-header-actions" aria-label="Compte et achats">
                <a
                    class="home-action"
                    href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
                    aria-label="Compte"
                >
                    <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="3.5"/>
                        <path stroke-linecap="round" d="M5 20c.7-3.4 3.2-5 7-5s6.3 1.6 7 5"/>
                    </svg>
                    <span>Compte</span>
                </a>
                <a
                    class="home-action"
                    href="{{ auth()->check() ? route('favoris.index') : route('login') }}"
                    aria-label="Favoris"
                >
                    <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M20.8 8.6c0 5.2-8.8 10.1-8.8 10.1S3.2 13.8 3.2 8.6A4.6 4.6 0 0112 6.1a4.6 4.6 0 018.8 2.5z"/>
                    </svg>
                    @if($nombreFavoris > 0)
                        <span class="home-action-count">{{ $nombreFavoris }}</span>
                    @endif
                    <span>Favoris</span>
                </a>
                <a
                    class="home-action"
                    href="{{ auth()->check() ? route('panier.index') : route('login') }}"
                    aria-label="Panier"
                >
                    <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.2 11.1a2 2 0 002 1.6h8.4a2 2 0 002-1.6L22 8H6"/>
                        <circle cx="10" cy="20" r="1"/>
                        <circle cx="18" cy="20" r="1"/>
                    </svg>
                    @if($nombreArticlesPanier > 0)
                        <span class="home-action-count">{{ $nombreArticlesPanier }}</span>
                    @endif
                    <span>Panier</span>
                </a>
            </nav>
        </div>

        <nav class="home-nav" aria-label="Navigation principale">
            <a href="{{ route('accueil') }}">Accueil</a>
            <a href="#categories">Catégories</a>
            <a href="#boutiques">Boutiques</a>
            @if($promotions->isNotEmpty())
                <a href="#promotions">Promotions</a>
            @endif
            <a href="#informations">Informations</a>
        </nav>
    </header>

    <section class="promo-hero" @if($promotions->isNotEmpty()) id="promotions" @endif>
        @if($promotions->isNotEmpty())
            <div
                class="promo-carousel"
                id="promotions-carousel"
                data-promo-carousel
                role="region"
                aria-roledescription="carrousel"
                aria-label="Promotions à la une"
                aria-live="polite"
                tabindex="0"
            >
                @foreach($promotions as $promotion)
                    <article
                        class="promo-slide"
                        data-promo-slide
                        role="group"
                        aria-roledescription="diapositive"
                        aria-label="{{ $loop->iteration }} sur {{ $promotions->count() }}"
                        @if(!$loop->first) hidden @endif
                    >
                        <img
                            class="promo-image"
                            src="{{ asset('storage/' . $promotion->image_path) }}"
                            alt=""
                        >
                        <div class="promo-copy">
                            <span class="promo-kicker">À la une · LeGrandMarché</span>
                            @if($loop->first)
                                <h1 class="promo-title">{{ $promotion->text }}</h1>
                            @else
                                <h2 class="promo-title">{{ $promotion->text }}</h2>
                            @endif
                            <a class="promo-cta" href="{{ $promotion->destination_url }}">
                                Découvrir l’offre <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($promotions->count() > 1)
                <div class="promo-controls" role="group" aria-label="Commandes du carrousel promotionnel">
                    <button
                        class="promo-control"
                        type="button"
                        data-promo-prev
                        aria-label="Afficher la promotion précédente"
                        aria-controls="promotions-carousel"
                    >‹</button>
                    <div class="promo-dots" role="group" aria-label="Choisir une promotion">
                        @foreach($promotions as $promotion)
                            <button
                                class="promo-dot"
                                type="button"
                                data-promo-dot="{{ $loop->index }}"
                                aria-label="Afficher la diapositive {{ $loop->iteration }}"
                                aria-controls="promotions-carousel"
                                aria-current="{{ $loop->first ? 'true' : 'false' }}"
                            ></button>
                        @endforeach
                    </div>
                    <button
                        class="promo-control"
                        type="button"
                        data-promo-next
                        aria-label="Afficher la promotion suivante"
                        aria-controls="promotions-carousel"
                    >›</button>
                </div>
            @endif
        @else
            <div class="promo-fallback">
                <span class="promo-kicker">L’élégance du shopping</span>
                <h1>Les belles découvertes commencent ici.</h1>
                <p>Explorez les boutiques et trouvez vos prochains coups de cœur.</p>
                <a class="promo-cta" href="#categories">
                    Explorer les catégories <span aria-hidden="true">→</span>
                </a>
            </div>
        @endif
    </section>

    <section class="home-reassurance" aria-label="Explorer LeGrandMarché">
        <a
            class="home-reassurance-item"
            href="{{ $promotions->isNotEmpty() ? '#promotions' : '#categories' }}"
        >
            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M6 4v6m12-6v6M5 12h14v8H5z"/>
            </svg>
            <span>{{ $promotions->isNotEmpty() ? 'Offres à découvrir' : 'Sélection à explorer' }}</span>
        </a>
        <a class="home-reassurance-item" href="#boutiques">
            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18l-2-6H5l-2 6zm2 0v10h14V10M9 20v-6h6v6"/>
            </svg>
            <span>Boutiques à parcourir</span>
        </a>
        <a
            class="home-reassurance-item"
            href="{{ auth()->check() ? route('favoris.index') : route('login') }}"
        >
            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M20.8 8.6c0 5.2-8.8 10.1-8.8 10.1S3.2 13.8 3.2 8.6A4.6 4.6 0 0112 6.1a4.6 4.6 0 018.8 2.5z"/>
            </svg>
            <span>Favoris à retrouver</span>
        </a>
        <a
            class="home-reassurance-item"
            href="{{ auth()->check() ? route('panier.index') : route('login') }}"
        >
            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.2 11.1a2 2 0 002 1.6h8.4a2 2 0 002-1.6L22 8H6"/>
                <circle cx="10" cy="20" r="1"/>
                <circle cx="18" cy="20" r="1"/>
            </svg>
            <span>Panier à retrouver</span>
        </a>
    </section>

    <!-- BOUTIQUES -->

    <section class="shops-section" id="boutiques">

        <div class="shops-heading">
            <div class="shops-label">Nos partenaires</div>
            <h2 class="shops-title">Découvrez nos boutiques</h2>
        </div>

        @if(isset($boutiques) && $boutiques->isNotEmpty())

            <div class="shops-list">

                @foreach($boutiques as $boutique)

                    @if($boutique->slug)

                        <a
                            href="{{ route('boutiques.show', $boutique->slug) }}"
                            class="shop-pill"
                        >
                            @if($boutique->logo)
                                <img
                                    src="{{ asset('storage/' . $boutique->logo) }}"
                                    alt="Logo {{ $boutique->nom }}"
                                    class="shop-logo-image"
                                >
                            @else
                                <span class="shop-icon">✦</span>
                            @endif
                            <span>{{ $boutique->nom }}</span>

                            <span class="shop-count">
                                {{ $boutique->produits_count }}
                                {{ $boutique->produits_count > 1 ? 'produits' : 'produit' }}
                            </span>
                            @if($boutique->categorie_boutique)
                                <span class="shop-count">{{ $boutique->categorie_boutique }}</span>
                            @endif
                        </a>

                    @else

                        <span class="shop-pill">
                            @if($boutique->logo)
                                <img
                                    src="{{ asset('storage/' . $boutique->logo) }}"
                                    alt="Logo {{ $boutique->nom }}"
                                    class="shop-logo-image"
                                >
                            @else
                                <span class="shop-icon">✦</span>
                            @endif
                            <span>{{ $boutique->nom }}</span>
                        </span>

                    @endif

                @endforeach

            </div>

        @else

            <p class="no-shops">
                Nos boutiques partenaires arrivent bientôt.
            </p>

        @endif

    </section>

    <!-- INTRODUCTION -->

    <section class="intro" id="informations">
        <div class="intro-label">L'univers LeGrandMarché</div>
        <h2>Le goût des belles découvertes.</h2>
        <p>
            Plusieurs boutiques, une seule destination.
            Découvrez les produits de nos commerçants partenaires.
        </p>
    </section>

    <section class="carousel-section" aria-labelledby="best-sellers-title">
        <div class="carousel-header">
            <div>
                <div class="section-label">Classement automatique</div>
                @if($produitsLesPlusVendus->isNotEmpty())
                    <h2 class="carousel-title" id="best-sellers-title">Meilleures ventes</h2>
                    <p class="carousel-description">
                        Produits classés par quantités vendues dans les commandes payées.
                    </p>
                @else
                    <h2 class="carousel-title" id="best-sellers-title">Produits populaires</h2>
                    <p class="carousel-description">
                        Aucune vente payée n’est enregistrée à ce jour : un classement réel n’est pas encore disponible.
                    </p>
                @endif
            </div>
            @if($produitsLesPlusVendus->count() > 1)
                <div class="carousel-controls">
                    <button class="carousel-control" type="button" data-carousel-prev
                            aria-label="Afficher les meilleures ventes précédentes" aria-controls="best-sellers-track">‹</button>
                    <button class="carousel-control" type="button" data-carousel-next
                            aria-label="Afficher les meilleures ventes suivantes" aria-controls="best-sellers-track">›</button>
                </div>
            @endif
        </div>
        @if($produitsLesPlusVendus->isNotEmpty())
            <div data-carousel role="region" aria-roledescription="carrousel" aria-label="Meilleures ventes">
                <div class="carousel-track" id="best-sellers-track" data-carousel-track tabindex="0"
                     aria-label="Produits les plus vendus" role="list">
                    @foreach($produitsLesPlusVendus as $produit)
                        <article class="best-seller-slide" role="listitem">
                            <a class="carousel-product-link" href="{{ route('produits.show', $produit) }}">
                                @if($produit->image_carrousel || $produit->image)
                                    <img class="carousel-product-image"
                                         src="{{ asset('storage/' . ($produit->image_carrousel ?: $produit->image)) }}"
                                         alt="{{ $produit->nom }}">
                                @else
                                    <span class="carousel-product-image-placeholder" aria-hidden="true">◇</span>
                                @endif
                                <span class="carousel-product-info">
                                    <span class="carousel-product-rank">N° {{ $loop->iteration }}</span>
                                    <span class="carousel-product-name">{{ $produit->nom }}</span>
                                    <span class="carousel-product-sales">
                                        {{ $produit->quantite_vendue }}
                                        {{ (int) $produit->quantite_vendue === 1 ? 'vente' : 'ventes' }}
                                    </span>
                                    <span class="carousel-product-shop">{{ $produit->boutique?->nom ?? 'Boutique partenaire' }}</span>
                                    <span class="carousel-product-price">{{ number_format((float) $produit->prix, 2, ',', ' ') }} €</span>
                                </span>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        @else
            <p class="carousel-empty">
                Les meilleures ventes apparaîtront automatiquement dès que des commandes payées seront enregistrées.
            </p>
        @endif
    </section>

    <!-- PRODUITS -->

    <section class="products-section" id="produits">

        <div class="section-top">
            <div>
                <div class="section-label">Notre sélection</div>
                <h2 class="section-title">Les collections</h2>
                <p class="section-subtitle">
                    Découvrez les produits proposés par nos boutiques.
                </p>
            </div>

            <form action="{{ route('accueil') }}" method="GET" class="search-form">
                <input
                    type="text"
                    name="recherche"
                    placeholder="Rechercher un produit..."
                    value="{{ request('recherche') }}"
                >

                @if(request('categorie'))
                    <input type="hidden" name="categorie" value="{{ request('categorie') }}">
                @endif

                <button type="submit">Rechercher →</button>
            </form>
        </div>

        @if(request('recherche'))
            <p style="font-size:13px; margin-bottom:20px; color:#b7b7b7;">
                Résultats pour :
                <strong style="color:#ffffff;">{{ request('recherche') }}</strong>
                <a href="{{ route('accueil') }}" style="color:#bd984e; margin-left:10px;">
                    Effacer la recherche
                </a>
            </p>
        @endif

        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif

        @if(session('erreur'))
            <div class="alert error">{{ session('erreur') }}</div>
        @endif

        <div class="category-list" id="categories">

            <div class="category-group">
                <a
                    href="{{ route('accueil', ['recherche' => request('recherche')]) }}"
                    class="category-all {{ !$categorieId ? 'active' : '' }}"
                >Toutes les catégories</a>
            </div>

            @foreach($categories as $categorie)
                <div class="category-group">
                    <a
                        href="{{ route('accueil', ['categorie' => $categorie->id, 'recherche' => request('recherche')]) }}"
                        class="category-parent-link {{ $categorieId == $categorie->id ? 'active' : '' }}"
                    >{{ $categorie->nom }}</a>
                    @foreach($categorie->sousCategories as $sousCategorie)
                        <a
                            href="{{ route('accueil', ['categorie' => $sousCategorie->id, 'recherche' => request('recherche')]) }}"
                            class="category-subpill {{ $categorieId == $sousCategorie->id ? 'active' : '' }}"
                        >{{ $sousCategorie->nom }}</a>
                    @endforeach
                </div>
            @endforeach

        </div>

        @if($produits->isNotEmpty())

            <div class="products-grid">

                @foreach($produits as $produit)

                    <article class="product-card">

                        <div class="product-image-wrap">

                            @if($produit->image)

                                <img
                                    src="{{ asset('storage/' . $produit->image) }}"
                                    alt="{{ $produit->nom }}"
                                    class="product-image"
                                >

                            @else

                                <div class="product-placeholder">◇</div>

                            @endif

                        </div>

                        <div class="product-info">

                            <div class="product-category">
                                @if($produit->categorie?->parent)
                                    {{ $produit->categorie->parent->nom }} ›
                                @endif
                                {{ $produit->categorie->nom ?? 'Collection' }}
                            </div>

                            <h3 class="product-name">
                                {{ $produit->nom }}
                            </h3>

                            <p class="product-description">
                                {{ $produit->description ?: 'Découvrez ce produit dans notre marketplace.' }}
                            </p>

                            <div class="product-price">
                                {{ number_format((float) $produit->prix, 2, ',', ' ') }} €
                            </div>

                            <div class="product-shop">
                                Boutique : {{ $produit->boutique->nom ?? 'Boutique partenaire' }}
                            </div>

                            <a
                                href="{{ route('produits.show', $produit->id) }}"
                                class="product-link"
                            >
                                Découvrir le produit
                            </a>

                            @auth

                                <form
                                    action="{{ route('panier.ajouter', $produit->id) }}"
                                    method="POST"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="product-add"
                                        @if($produit->stock < 1) disabled @endif
                                    >
                                        @if($produit->stock > 0)
                                            Ajouter au panier
                                        @else
                                            Rupture de stock
                                        @endif
                                    </button>
                                </form>

                            @else

                                <a
                                    href="{{ route('login') }}"
                                    class="product-login"
                                >
                                    Se connecter pour acheter
                                </a>

                            @endauth

                        </div>

                    </article>

                @endforeach

            </div>

        @else

            <div class="empty-state">
                <h3>Aucun produit trouvé</h3>

                <p>
                    Essaie avec un autre nom de produit ou une autre catégorie.
                </p>

                <a
                    href="{{ route('accueil') }}"
                    class="product-link"
                    style="max-width:220px; margin:25px auto 0;"
                >
                    Voir tous les produits
                </a>
            </div>

        @endif

    </section>

    <!-- PIED DE PAGE -->

    <footer class="site-footer">

        <div class="footer-brand">LeGrandMarché</div>

        <p>
            L'élégance du shopping.<br>
            Découvrez, explorez et commandez auprès de nos boutiques partenaires.
        </p>

        <div class="footer-bottom">
            © {{ date('Y') }} LeGrandMarché — Tous droits réservés.
        </div>

    </footer>

</div>
    <script>
        document.querySelectorAll('[data-promo-carousel]').forEach((carousel) => {
            const slides = Array.from(carousel.querySelectorAll('[data-promo-slide]'));
            const controls = carousel.parentElement.querySelector('.promo-controls');

            if (slides.length < 2 || !controls) {
                return;
            }

            const previous = controls.querySelector('[data-promo-prev]');
            const next = controls.querySelector('[data-promo-next]');
            const dots = Array.from(controls.querySelectorAll('[data-promo-dot]'));
            let activeIndex = 0;

            const showSlide = (index) => {
                slides[activeIndex].hidden = true;
                dots[activeIndex].setAttribute('aria-current', 'false');
                activeIndex = (index + slides.length) % slides.length;
                slides[activeIndex].hidden = false;
                dots[activeIndex].setAttribute('aria-current', 'true');
            };

            previous.addEventListener('click', () => showSlide(activeIndex - 1));
            next.addEventListener('click', () => showSlide(activeIndex + 1));
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => showSlide(index));
            });
            carousel.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                    event.preventDefault();
                    showSlide(activeIndex + (event.key === 'ArrowLeft' ? -1 : 1));
                }
            });
        });

        document.querySelectorAll('[data-carousel]').forEach((carousel) => {
            const track = carousel.querySelector('[data-carousel-track]');
            const previous = carousel.parentElement.querySelector('[data-carousel-prev]');
            const next = carousel.parentElement.querySelector('[data-carousel-next]');

            if (!track || !previous || !next) {
                return;
            }

            const updateControls = () => {
                previous.disabled = track.scrollLeft <= 1;
                next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
            };
            const scroll = (direction) => {
                track.scrollBy({
                    left: direction * track.clientWidth * 0.85,
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                });
            };

            previous.addEventListener('click', () => scroll(-1));
            next.addEventListener('click', () => scroll(1));
            track.addEventListener('scroll', updateControls, { passive: true });
            track.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                    event.preventDefault();
                    scroll(event.key === 'ArrowLeft' ? -1 : 1);
                }
            });
            window.addEventListener('resize', updateControls);
            updateControls();
        });
    </script>
</body>
</html>
