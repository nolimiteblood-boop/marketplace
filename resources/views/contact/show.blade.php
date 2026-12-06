<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings->title }} | LeGrandMarché</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #111;
            color: #fff;
            font-family: Arial, sans-serif;
        }
        main {
            width: min(680px, 100%);
            margin: 0 auto;
            padding: clamp(24px, 6vw, 48px);
            border: 1px solid #333;
            border-radius: 20px;
            background: #1c1c1c;
        }
        a { color: #bd984e; }
        .brand {
            display: inline-block;
            margin-bottom: 32px;
            font-family: Georgia, serif;
            font-size: 22px;
            text-decoration: none;
        }
        h1 { margin: 0 0 12px; color: #bd984e; font-size: clamp(26px, 6vw, 36px); }
        p { color: #bbb; line-height: 1.6; }
        label { display: block; margin: 18px 0 7px; color: #e8d5ae; font-weight: 600; }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #4a4a4a;
            border-radius: 9px;
            background: #111;
            color: #fff;
            font: inherit;
        }
        textarea { min-height: 150px; resize: vertical; }
        button {
            margin-top: 20px;
            padding: 13px 20px;
            border: 0;
            border-radius: 9px;
            background: #bd984e;
            color: #111;
            font-weight: 700;
            cursor: pointer;
        }
        .notice { margin: 20px 0; padding: 14px; border-radius: 9px; }
        .success { background: #17351f; color: #c4e7cd; }
        .errors { background: #421f1f; color: #ffc9c9; }
        .field-error { margin: 6px 0 0; color: #ffaaaa; font-size: 13px; }
    </style>
</head>
<body>
<main>
    <a class="brand" href="{{ route('accueil') }}">LeGrandMarché</a>
    <h1>{{ $settings->title }}</h1>
    <p>{{ $settings->instructions }}</p>

    @if(session('success'))
        <div class="notice success" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="notice errors" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('contact.store') }}">
        @csrf
        <label for="name">Nom</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autocomplete="name">
        @error('name')<p class="field-error">{{ $message }}</p>@enderror

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror

        <label for="subject">Sujet</label>
        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="255" required>
        @error('subject')<p class="field-error">{{ $message }}</p>@enderror

        <label for="message">Message</label>
        <textarea id="message" name="message" maxlength="5000" required>{{ old('message') }}</textarea>
        @error('message')<p class="field-error">{{ $message }}</p>@enderror

        <button type="submit">Envoyer le message</button>
    </form>

    <p><a href="{{ route('accueil') }}">← Retour à l’accueil</a></p>
</main>
</body>
</html>
