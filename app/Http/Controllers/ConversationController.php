<?php

namespace App\Http\Controllers;

use App\Models\Boutique;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->visibleTo($user)
            ->with(['client', 'boutique', 'lastMessage'])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id),
            ])
            ->latest('updated_at')
            ->paginate(15);

        return view('messages.index', compact('conversations'));
    }

    public function start(Request $request, Boutique $boutique): RedirectResponse
    {
        abort_unless((int) $boutique->user_id !== (int) $request->user()->id, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $conversation = Conversation::firstOrCreate([
            'client_id' => $request->user()->id,
            'boutique_id' => $boutique->id,
        ]);

        $this->sendMessage($conversation, $request->user(), $data['body']);

        return redirect()
            ->route('messages.show', $conversation)
            ->with('success', 'Ton message a été envoyé à la boutique.');
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorizeParticipant($conversation, $request->user());

        $conversation->load(['client', 'boutique']);
        $conversation->messages()
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->paginate(30);

        return view('messages.show', compact('conversation', 'messages'));
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($conversation, $user);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $this->sendMessage($conversation, $user, $data['body']);

        return redirect()
            ->route('messages.show', $conversation)
            ->with('success', 'Ton message a été envoyé.');
    }

    private function visibleTo(User $user)
    {
        return Conversation::query()->where(function ($query) use ($user) {
            $query->where('client_id', $user->id)
                ->orWhereHas('boutique', fn ($boutique) => $boutique
                    ->where('user_id', $user->id));
        });
    }

    private function authorizeParticipant(Conversation $conversation, User $user): void
    {
        abort_unless(
            (int) $conversation->client_id === (int) $user->id
                || (int) $conversation->boutique()->value('user_id') === (int) $user->id,
            403
        );
    }

    private function sendMessage(
        Conversation $conversation,
        User $sender,
        string $body
    ): void {
        $this->authorizeParticipant($conversation, $sender);

        DB::transaction(function () use ($conversation, $sender, $body) {
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            $conversation->touch();
            $boutiqueOwner = $conversation->boutique()
                ->firstOrFail()
                ->utilisateur()
                ->firstOrFail();
            $merchantReply = (int) $sender->id === (int) $boutiqueOwner->id;

            $recipient = $merchantReply
                ? $conversation->client()->firstOrFail()
                : $boutiqueOwner;

            abort_if(!$recipient, 404);

            $recipient->notify(
                new MessageReceived($conversation, $message, $merchantReply)
            );
        });
    }
}
