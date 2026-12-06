<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color:#bd984e;">
            Formulaire de contact du site
        </h2>
    </x-slot>

    <div class="py-10" style="background:#111;min-height:80vh;color:#fff;">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if(session('success'))
                <div class="rounded-xl p-4" style="background:#17351f;color:#c4e7cd;">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="rounded-xl p-4" style="background:#421f1f;color:#ffc9c9;">
                    <ul class="list-disc ml-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-2xl p-6 sm:p-8" style="background:#1c1c1c;border:1px solid #333;">
                <h1 class="text-2xl font-bold mb-2" style="color:#bd984e;">Configuration du formulaire public</h1>
                <p class="mb-6 text-sm" style="color:#aaa;">
                    Les demandes sont conservées dans cette boîte de réception. Une notification par e-mail est aussi envoyée au destinataire configuré.
                </p>

                <form method="POST" action="{{ route('admin.contact.update') }}" class="space-y-5">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="title" class="block mb-2 font-semibold" style="color:#e8d5ae;">Titre</label>
                        <input id="title" name="title" value="{{ old('title', $settings->title) }}" required maxlength="150"
                               class="w-full rounded-xl border-gray-600 bg-gray-900 text-white">
                    </div>
                    <div>
                        <label for="instructions" class="block mb-2 font-semibold" style="color:#e8d5ae;">Instructions</label>
                        <textarea id="instructions" name="instructions" required maxlength="2000" rows="4"
                                  class="w-full rounded-xl border-gray-600 bg-gray-900 text-white">{{ old('instructions', $settings->instructions) }}</textarea>
                    </div>
                    <div>
                        <label for="recipient_email" class="block mb-2 font-semibold" style="color:#e8d5ae;">E-mail destinataire</label>
                        <input id="recipient_email" name="recipient_email" type="email"
                               value="{{ old('recipient_email', $settings->recipient_email) }}" required maxlength="255"
                               class="w-full rounded-xl border-gray-600 bg-gray-900 text-white">
                    </div>
                    <button type="submit" class="rounded-xl px-5 py-3 font-bold"
                            style="background:#bd984e;color:#111;">Enregistrer le formulaire</button>
                </form>
            </section>

            <section class="rounded-2xl p-6 sm:p-8" style="background:#1c1c1c;border:1px solid #333;">
                <h2 class="text-2xl font-bold mb-5" style="color:#bd984e;">Messages reçus</h2>
                @forelse($submissions as $submission)
                    <article class="border-t border-gray-700 py-5">
                        <div class="flex flex-wrap justify-between gap-2">
                            <h3 class="font-bold">{{ $submission->subject }}</h3>
                            <time class="text-sm text-gray-400">{{ $submission->created_at->format('d/m/Y H:i') }}</time>
                        </div>
                        <p class="mt-2 text-sm" style="color:#e8d5ae;">
                            {{ $submission->name }} ·
                            <a class="underline" style="color:#bd984e;" href="mailto:{{ $submission->email }}">{{ $submission->email }}</a>
                        </p>
                        <p class="mt-3 whitespace-pre-line text-sm" style="color:#ccc;">{{ $submission->message }}</p>
                        <p class="mt-3 text-xs text-gray-400">
                            Notification e-mail :
                            @if($submission->mail_status === 'sent')
                                envoyée à {{ $submission->recipient_email }}
                            @elseif($submission->mail_status === 'failed')
                                échec d’envoi — le message reste dans cette boîte de réception
                            @elseif($submission->mail_status === 'pending')
                                en cours d’envoi
                            @else
                                destinataire non configuré lors de la réception
                            @endif
                        </p>
                    </article>
                @empty
                    <p class="text-gray-400">Aucun message reçu pour le moment.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
