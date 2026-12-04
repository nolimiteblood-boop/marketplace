<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PrivateMessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_client_can_contact_a_shop_and_merchant_reply_notifies_client(): void
    {
        [$client, $merchant, $boutique] = $this->participants();

        $this->actingAs($client)
            ->post(route('boutiques.messages.store', $boutique), ['body' => 'Une question'])
            ->assertRedirect();

        $conversation = Conversation::firstOrFail();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Une question',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $merchant->id,
            'type' => MessageReceived::class,
        ]);
        $this->actingAs($merchant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<span class="ma-message-count">1</span>', false)
            ->assertSee('<span class="ma-notification-count">1</span>', false);
        $this->actingAs($client)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Boutique messages');

        $this->actingAs($merchant)
            ->post(route('messages.store', $conversation), ['body' => 'Voici la réponse'])
            ->assertRedirect();

        $notification = $client->notifications()
            ->where('type', MessageReceived::class)
            ->latest()
            ->firstOrFail();
        $this->assertSame('reponse_commercant', $notification->data['type']);
        $this->assertSame($conversation->id, $notification->data['conversation_id']);
    }

    public function test_unrelated_user_cannot_read_or_mark_a_conversation_as_read(): void
    {
        [$client, , $boutique] = $this->participants();
        $conversation = Conversation::create([
            'client_id' => $client->id,
            'boutique_id' => $boutique->id,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Message privé',
        ]);
        $attacker = User::factory()->create();

        $this->actingAs($attacker)
            ->get(route('messages.show', $conversation))
            ->assertForbidden();

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'read_at' => null,
        ]);
    }

    public function test_recipient_opening_a_conversation_marks_only_incoming_messages_read(): void
    {
        [$client, $merchant, $boutique] = $this->participants();
        $conversation = Conversation::create([
            'client_id' => $client->id,
            'boutique_id' => $boutique->id,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Message à lire',
        ]);

        $this->actingAs($merchant)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Message à lire');

        $this->assertNotNull($message->fresh()->read_at);
    }

    private function participants(): array
    {
        $client = User::factory()->create();
        $merchant = User::factory()->create(['role' => 'commercant']);
        $boutique = Boutique::create([
            'user_id' => $merchant->id,
            'nom' => 'Boutique messages',
            'slug' => 'boutique-'.Str::uuid(),
            'statut' => 'active',
        ]);

        return [$client, $merchant, $boutique];
    }
}
