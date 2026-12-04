<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl" style="color:#bd984e;">Messagerie privée</h2>
    </x-slot>

    <div style="min-height:75vh;background:#111;padding:32px 16px;color:#fff;">
        <div style="max-width:900px;margin:auto;">
            @if(session('success'))
                <div style="padding:14px;margin-bottom:18px;background:#173d29;color:#8ee0a9;">{{ session('success') }}</div>
            @endif
            <p style="color:#aaa;margin-bottom:22px;">Tes conversations avec les boutiques.</p>

            @forelse($conversations as $conversation)
                @php
                    $nom = (int) $conversation->client_id === (int) auth()->id()
                        ? $conversation->boutique->nom
                        : $conversation->client->name;
                @endphp
                <a href="{{ route('messages.show', $conversation) }}"
                   style="display:block;padding:20px;margin-bottom:12px;background:#1c1c1c;border:1px solid #333;color:#fff;text-decoration:none;">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                        <strong>{{ $nom }}</strong>
                        @if($conversation->unread_count > 0)
                            <span style="color:#bd984e;">{{ $conversation->unread_count }} non lu(s)</span>
                        @endif
                    </div>
                    <p style="color:#aaa;margin-top:8px;">
                        {{ \Illuminate\Support\Str::limit($conversation->lastMessage?->body ?? 'Conversation ouverte', 120) }}
                    </p>
                    <small style="display:block;margin-top:8px;color:#777;">
                        {{ $conversation->updated_at?->format('d/m/Y à H:i') }}
                    </small>
                </a>
            @empty
                <div style="padding:28px;background:#1c1c1c;border:1px solid #333;color:#aaa;">
                    Tu n’as pas encore de conversation. Écris à une boutique depuis sa page.
                </div>
            @endforelse
            <div style="margin-top:20px;">{{ $conversations->links() }}</div>
        </div>
    </div>
</x-app-layout>
