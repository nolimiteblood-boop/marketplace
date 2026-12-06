<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight" style="color:#bd984e;">
            Contact
        </h2>
    </x-slot>

    <div class="px-4 py-10 sm:px-6 lg:px-8" style="background:#111111;">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 lg:grid-cols-5">
            <section class="space-y-6 lg:col-span-2" aria-labelledby="contact-title">
                <div class="rounded-2xl border p-6 sm:p-8" style="background:#1c1c1c;border-color:#333333;">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em]" style="color:#bd984e;">
                        {{ $settings->company_name }}
                    </p>
                    <h1 id="contact-title" class="text-3xl font-bold sm:text-4xl" style="color:#ffffff;">
                        {{ $settings->title }}
                    </h1>
                    <p class="mt-4 whitespace-pre-line leading-7" style="color:#cccccc;">
                        {{ $settings->instructions }}
                    </p>
                </div>

                <div class="rounded-2xl border p-6 sm:p-8" style="background:#1c1c1c;border-color:#333333;">
                    <h2 class="text-lg font-semibold" style="color:#ffffff;">Nos coordonnées</h2>
                    <dl class="mt-5 space-y-5">
                        @if($settings->show_email && $settings->recipient_email)
                            <div>
                                <dt class="text-sm" style="color:#aaaaaa;">Adresse e-mail</dt>
                                <dd class="mt-1">
                                    <a href="mailto:{{ $settings->recipient_email }}" class="font-medium underline" style="color:#bd984e;">
                                        {{ $settings->recipient_email }}
                                    </a>
                                </dd>
                            </div>
                        @endif

                        @if($settings->show_phone && $settings->phone)
                            <div>
                                <dt class="text-sm" style="color:#aaaaaa;">Téléphone</dt>
                                <dd class="mt-1">
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->phone) }}" class="font-medium underline" style="color:#bd984e;">
                                        {{ $settings->phone }}
                                    </a>
                                </dd>
                            </div>
                        @endif

                        @if($settings->show_address && $settings->postal_address)
                            <div>
                                <dt class="text-sm" style="color:#aaaaaa;">Adresse postale</dt>
                                <dd class="mt-1 whitespace-pre-line" style="color:#ffffff;">{{ $settings->postal_address }}</dd>
                            </div>
                        @endif

                        @if($settings->show_hours && $settings->availability_hours)
                            <div>
                                <dt class="text-sm" style="color:#aaaaaa;">Disponibilité</dt>
                                <dd class="mt-1 whitespace-pre-line" style="color:#ffffff;">{{ $settings->availability_hours }}</dd>
                            </div>
                        @endif

                        @if($settings->show_social_links && $settings->social_links)
                            <div>
                                <dt class="text-sm" style="color:#aaaaaa;">Réseaux sociaux</dt>
                                <dd class="mt-2 flex flex-wrap gap-3">
                                    @foreach($settings->social_links as $socialLink)
                                        <a href="{{ $socialLink['url'] }}" target="_blank" rel="noopener noreferrer"
                                           class="rounded-full border px-4 py-2 text-sm font-medium"
                                           style="border-color:#bd984e;color:#bd984e;">
                                            {{ $socialLink['label'] }}
                                        </a>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            <section class="rounded-2xl border p-6 sm:p-8 lg:col-span-3" style="background:#1c1c1c;border-color:#333333;">
                <h2 class="text-2xl font-bold" style="color:#ffffff;">Écrivez-nous</h2>
                <p class="mt-2 text-sm" style="color:#aaaaaa;">
                    Notre équipe vous répondra dès que possible.
                </p>

                @if(session('success'))
                    <div class="mt-6 rounded-xl p-4" style="background:#17351f;color:#c4e7cd;" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mt-6 rounded-xl p-4" style="background:#421f1f;color:#ffc9c9;" role="alert">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-5">
                    @csrf
                    <div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="website">Ne pas remplir ce champ</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold" style="color:#e8d5ae;">Nom et prénom</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255"
                               required autocomplete="name" class="w-full rounded-xl">
                        @error('name')<p class="mt-2 text-sm text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold" style="color:#e8d5ae;">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255"
                               required autocomplete="email" class="w-full rounded-xl">
                        @error('email')<p class="mt-2 text-sm text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="subject" class="mb-2 block text-sm font-semibold" style="color:#e8d5ae;">Sujet</label>
                        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="255"
                               required class="w-full rounded-xl">
                        @error('subject')<p class="mt-2 text-sm text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="message" class="mb-2 block text-sm font-semibold" style="color:#e8d5ae;">Message</label>
                        <textarea id="message" name="message" rows="6" maxlength="5000" required
                                  class="w-full rounded-xl">{{ old('message') }}</textarea>
                        @error('message')<p class="mt-2 text-sm text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="rounded-xl px-6 py-3 font-bold transition hover:brightness-110"
                            style="background:#bd984e;color:#111111;">
                        Envoyer le message
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
