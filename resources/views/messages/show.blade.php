<x-app-layout>
    <x-slot name="header">
        <div>
            <p style="color:#bd984e;font-size:12px;">Conversation privée</p>
            <h2 class="font-semibold text-xl">
                {{ (int) $conversation->client_id === (int) auth()->id()
                    ? $conversation->boutique->nom
                    : $conversation->client->name }}
            </h2>
        </div>
    </x-slot>

    <div style="min-height:75vh;background:#111;padding:30px 16px;color:#fff;">
        <div style="max-width:850px;margin:auto;">
            @if(session('success'))
                <div style="padding:14px;margin-bottom:18px;background:#173d29;color:#8ee0a9;">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div style="padding:14px;margin-bottom:18px;background:#481f1f;color:#ffaaaa;">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div style="margin-bottom:16px;">
                <a href="{{ route('messages.index') }}" style="color:#bd984e;">← Toutes les conversations</a>
            </div>

            <div style="padding:22px;background:#1c1c1c;border:1px solid #333;">
                @foreach($messages->getCollection()->reverse() as $message)
                    @php
                        $mine = (int) $message->sender_id === (int) auth()->id();
                    @endphp
                    <div style="display:flex;justify-content:{{ $mine ? 'flex-end' : 'flex-start' }};margin:12px 0;">
                        <div style="max-width:min(80%,560px);padding:13px 16px;background:{{ $mine ? '#332a1b' : '#252525' }};border:1px solid {{ $mine ? '#725a34' : '#383838' }};">
                            <strong style="color:#bd984e;font-size:12px;">{{ $mine ? 'Vous' : $message->sender->name }}</strong>
                            <p style="white-space:pre-wrap;overflow-wrap:anywhere;margin:7px 0;">{{ $message->body }}</p>
                            <small style="color:#888;">{{ $message->created_at->format('d/m/Y à H:i') }}</small>
                        </div>
                    </div>
                @endforeach
                @if($messages->isEmpty())
                    <p style="color:#aaa;">Aucun message pour le moment.</p>
                @endif
            </div>
            <div style="margin:16px 0;">{{ $messages->links() }}</div>

            <form action="{{ route('messages.store', $conversation) }}" method="POST"
                  style="padding:20px;background:#1c1c1c;border:1px solid #333;">
                @csrf
                <label for="message-body" style="display:block;margin-bottom:8px;">Votre message</label>
                <textarea id="message-body" name="body" required maxlength="5000"
                          style="width:100%;min-height:110px;padding:12px;background:#151515;color:#fff;border:1px solid #444;">{{ old('body') }}</textarea>
                <button type="submit" style="margin-top:12px;padding:12px 18px;background:#bd984e;color:#111;border:0;font-weight:700;cursor:pointer;">
                    Envoyer
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
