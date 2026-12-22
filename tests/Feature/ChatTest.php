<?php

namespace Tests\Feature;

use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_send_messages_and_mark_them_as_read(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $response = $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Hello Bob']);

        $response->assertCreated()
            ->assertJsonPath('message', 'Hello Bob')
            ->assertJsonPath('sender_id', $alice->id)
            ->assertJsonPath('receiver_id', $bob->id)
            ->assertJsonPath('is_read', false);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Hello Bob',
            'is_read' => false,
        ]);
        $this->assertSame(1, $bob->notifications()->count());
        Event::assertDispatched(MessageSent::class);

        $this->actingAs($alice)->get('/chat')
            ->assertOk()
            ->assertSee('Bob');
        $this->actingAs($alice)->get("/chat/{$bob->id}")
            ->assertOk()
            ->assertSee('Hello Bob');

        $this->actingAs($alice)->get('/chat?q=Bob')
            ->assertOk()
            ->assertSee('Bob');

        // Opening the conversation as Bob marks Alice's message as read.
        $this->actingAs($bob)->get("/chat/{$alice->id}")
            ->assertOk()
            ->assertSee('Hello Bob');

        $this->assertTrue(Message::firstOrFail()->is_read);
        Event::assertDispatched(MessageRead::class);

        // Bob can also mark the conversation read through the endpoint.
        Message::create(['sender_id' => $alice->id, 'receiver_id' => $bob->id, 'message' => 'Second']);
        $this->actingAs($bob)->postJson("/chat/{$alice->id}/read")->assertNoContent();
        $this->assertSame(0, Message::where('receiver_id', $bob->id)->where('is_read', false)->count());
    }

    public function test_user_cannot_chat_with_themselves_or_send_invalid_messages(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->get("/chat/{$alice->id}")->assertNotFound();
        $this->actingAs($alice)->postJson("/chat/{$alice->id}", ['message' => 'To myself'])->assertForbidden();
        $this->actingAs($alice)->postJson("/chat/{$alice->id}/read")->assertNotFound();
        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => ''])->assertUnprocessable();
        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => str_repeat('a', 2001)])->assertUnprocessable();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_message_is_still_saved_when_the_broadcast_server_is_unavailable(): void
    {
        Broadcast::partialMock()
            ->shouldReceive('connection')
            ->andThrow(new \Illuminate\Broadcasting\BroadcastException('Reverb is not running'));

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Saved offline'])
            ->assertCreated()
            ->assertJsonPath('message', 'Saved offline');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Saved offline',
        ]);
        $this->assertSame(1, $bob->notifications()->count());
    }

    private function configureBroadcasting(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 8080,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);

        // Channel routes are registered on the default broadcaster at boot; register them
        // on the Reverb driver after switching the connection for this test.
        Broadcast::driver('reverb');
        require base_path('routes/channels.php');
    }

    public function test_chat_channels_only_authorize_their_participants(): void
    {
        $this->configureBroadcasting();

        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $eve = User::factory()->create();

        $authorize = fn (User $user, string $channel) => $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => $channel,
        ]);

        $authorize($alice, "private-user.{$alice->id}")->assertOk();
        $authorize($eve, "private-user.{$alice->id}")->assertForbidden();
        $authorize($eve, "private-user.{$bob->id}")->assertForbidden();

        $pair = min($alice->id, $bob->id).'.'.max($alice->id, $bob->id);
        $authorize($alice, "private-conversation.{$pair}")->assertOk();
        $authorize($bob, "private-conversation.{$pair}")->assertOk();
        $authorize($eve, "private-conversation.{$pair}")->assertForbidden();
    }

    public function test_guests_cannot_authorize_private_channels(): void
    {
        $this->configureBroadcasting();

        $alice = User::factory()->create();

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-user.{$alice->id}",
        ])->assertForbidden();
    }
}
