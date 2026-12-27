<?php

namespace Tests\Feature;

use App\Events\MessageDeleted;
use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame(1, $bob->unreadNotifications()->count());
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
        $this->assertSame(0, $bob->unreadNotifications()->count());
        $this->assertNotNull($bob->notifications()->firstOrFail()->read_at);
        Event::assertDispatched(MessageRead::class);

        // Bob can also mark the conversation read through the endpoint.
        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Second'])->assertCreated();
        $this->assertSame(1, $bob->unreadNotifications()->count());
        $this->actingAs($bob)->postJson("/chat/{$alice->id}/read")->assertNoContent();
        $this->assertSame(0, Message::where('receiver_id', $bob->id)->where('is_read', false)->count());
        $this->assertSame(0, $bob->unreadNotifications()->count());
    }

    public function test_reading_one_conversation_clears_only_that_contacts_notifications(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $carol = User::factory()->create(['name' => 'Carol']);

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'From Alice'])->assertCreated();
        $this->actingAs($carol)->postJson("/chat/{$bob->id}", ['message' => 'From Carol'])->assertCreated();

        $this->assertSame(2, $bob->unreadNotifications()->count());

        $this->actingAs($bob)->get("/chat/{$alice->id}")->assertOk();
        $this->assertSame(1, $bob->unreadNotifications()->count());

        $this->actingAs($bob)->postJson("/chat/{$carol->id}/read")->assertNoContent();
        $this->assertSame(0, $bob->unreadNotifications()->count());
    }

    public function test_notification_summary_updates_after_reading_and_new_contact(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Hello'])->assertCreated();

        $this->actingAs($bob)->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('notifications.0.sender_name', 'Alice')
            ->assertJsonPath('notifications.0.read', false)
            ->assertJsonPath('notifications.0.url', route('chat.show', $alice));

        $this->actingAs($bob)->get('/dashboard')
            ->assertOk()
            ->assertSee('Alice sent you a message')
            ->assertSee(route('chat.show', $alice), false);

        $this->actingAs($bob)->get("/chat/{$alice->id}")->assertOk();
        $this->actingAs($bob)->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread', 0)
            ->assertJsonPath('notifications.0.read', true);

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Again'])->assertCreated();
        $this->actingAs($bob)->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('notifications.0.read', false);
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
            ->andThrow(new BroadcastException('Reverb is not running'));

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

    public function test_chat_sidebar_only_shows_conversations_and_the_opened_contact(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'role' => 'traveler']);
        $bob = User::factory()->create(['name' => 'Bob', 'role' => 'traveler']);
        $local = User::factory()->create(['name' => 'Local Guide', 'role' => 'local']);
        User::factory()->create(['name' => 'Site Admin', 'role' => 'admin']);

        Message::create(['sender_id' => $alice->id, 'receiver_id' => $bob->id, 'message' => 'Hello Bob']);

        $this->actingAs($alice)->get('/chat')
            ->assertOk()
            ->assertSee('Bob')
            ->assertSee('Hello Bob')
            ->assertDontSee('Local Guide')
            ->assertDontSee('Site Admin');

        $this->actingAs($alice)->get("/chat/{$local->id}")
            ->assertOk()
            ->assertSee('Bob')
            ->assertSee('Local Guide')
            ->assertDontSee('Site Admin');

        $this->actingAs($alice)->get('/chat?q=Site')
            ->assertOk()
            ->assertSee('Site Admin');

        $this->actingAs($alice)->getJson('/chat/users')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonFragment(['name' => 'Bob', 'role' => 'Traveler'])
            ->assertJsonMissing(['name' => 'Local Guide'])
            ->assertJsonMissing(['name' => 'Site Admin']);
    }

    public function test_forward_recipient_list_only_includes_existing_contacts(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $carol = User::factory()->create(['name' => 'Carol']);
        User::factory()->create(['name' => 'Stranger']);

        Message::create(['sender_id' => $alice->id, 'receiver_id' => $bob->id, 'message' => 'Hi Bob']);
        Message::create(['sender_id' => $carol->id, 'receiver_id' => $alice->id, 'message' => 'Hi Alice from Carol']);

        $this->actingAs($alice)->getJson('/chat/users')
            ->assertOk()
            ->assertJsonCount(2, 'users')
            ->assertJsonFragment(['name' => 'Bob'])
            ->assertJsonFragment(['name' => 'Carol'])
            ->assertJsonMissing(['name' => 'Stranger']);

        $this->actingAs($alice)->getJson('/chat/users?q=Carol')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonFragment(['name' => 'Carol']);

        $this->actingAs($alice)->getJson('/chat/users?q=Stranger')
            ->assertOk()
            ->assertJsonCount(0, 'users');
    }

    public function test_users_can_send_image_video_and_voice_attachments(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);
        Storage::fake('public');

        $alice = User::factory()->create();
        $local = User::factory()->create(['role' => 'local']);

        $files = [
            ['image', 'photo.jpg', UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg')],
            ['video', 'clip.mp4', UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4')],
            ['audio', 'voice.webm', UploadedFile::fake()->create('voice.webm', 50, 'audio/webm')],
        ];

        foreach ($files as [$type, $name, $file]) {
            $response = $this->actingAs($alice)->post(
                "/chat/{$local->id}",
                ['type' => $type, 'attachment' => $file],
                ['Accept' => 'application/json']
            );

            $response->assertCreated()
                ->assertJsonPath('type', $type)
                ->assertJsonPath('attachment_name', $name);

            $this->assertStringContainsString('/storage/chat/', (string) $response->json('attachment_url'));
        }

        $this->assertDatabaseCount('messages', 3);
        foreach (Message::all() as $message) {
            $this->assertNotNull($message->attachment_path);
            Storage::disk('public')->assertExists($message->attachment_path);
        }

        $this->assertSame('Photo', Message::where('type', 'image')->firstOrFail()->preview);
        $this->assertSame('Video', Message::where('type', 'video')->firstOrFail()->preview);
        $this->assertSame('Voice message', Message::where('type', 'audio')->firstOrFail()->preview);
    }

    public function test_media_messages_require_a_valid_attachment(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);
        Storage::fake('public');

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['type' => 'image'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');

        $this->actingAs($alice)->postJson("/chat/{$bob->id}", ['message' => 'Plain text'])
            ->assertCreated();

        $this->actingAs($alice)->post(
            "/chat/{$bob->id}",
            ['type' => 'image', 'attachment' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')],
            ['Accept' => 'application/json']
        )->assertUnprocessable()->assertJsonValidationErrors('attachment');

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_sender_can_edit_and_delete_own_messages_but_others_cannot(): void
    {
        Event::fake([MessageSent::class, MessageRead::class, MessageUpdated::class, MessageDeleted::class]);

        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $eve = User::factory()->create();
        $message = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Original message',
        ]);

        $this->actingAs($eve)->patchJson("/chat/messages/{$message->id}", ['message' => 'Hacked'])
            ->assertForbidden();
        $this->actingAs($bob)->deleteJson("/chat/messages/{$message->id}")
            ->assertForbidden();

        $this->actingAs($alice)->patchJson("/chat/messages/{$message->id}", ['message' => 'Edited message'])
            ->assertOk()
            ->assertJsonPath('message', 'Edited message');
        $this->assertDatabaseHas('messages', ['id' => $message->id, 'message' => 'Edited message']);
        Event::assertDispatched(MessageUpdated::class);

        $this->actingAs($alice)->deleteJson("/chat/messages/{$message->id}")
            ->assertNoContent();
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        Event::assertDispatched(MessageDeleted::class);
    }

    public function test_chat_messages_polling_endpoint_returns_only_new_messages_for_participants(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $carol = User::factory()->create();

        $first = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'First message',
        ]);
        $second = Message::create([
            'sender_id' => $bob->id,
            'receiver_id' => $alice->id,
            'message' => 'Second message',
        ]);
        Message::create([
            'sender_id' => $carol->id,
            'receiver_id' => $bob->id,
            'message' => 'Unrelated message',
        ]);
        Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $carol->id,
            'message' => 'Alice and Carol only',
        ]);

        $this->actingAs($bob)->getJson("/chat/{$alice->id}/messages")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.message', 'First message')
            ->assertJsonPath('1.message', 'Second message');

        $third = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Third message',
        ]);

        $this->actingAs($bob)->getJson("/chat/{$alice->id}/messages?after={$second->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $third->id)
            ->assertJsonPath('0.message', 'Third message');

        $this->actingAs($bob)->getJson("/chat/{$carol->id}/messages")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.message', 'Unrelated message');

        $this->actingAs($bob)->getJson("/chat/{$bob->id}/messages")->assertNotFound();
    }

    public function test_admin_can_edit_and_delete_messages_belonging_to_other_users(): void
    {
        Event::fake([MessageSent::class, MessageRead::class, MessageUpdated::class, MessageDeleted::class]);

        $admin = User::factory()->create(['role' => 'admin']);
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $message = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Original by Alice',
        ]);

        $this->actingAs($admin)->patchJson("/chat/messages/{$message->id}", ['message' => 'Moderated by Admin'])
            ->assertOk()
            ->assertJsonPath('message', 'Moderated by Admin');
        $this->assertDatabaseHas('messages', ['id' => $message->id, 'message' => 'Moderated by Admin']);
        Event::assertDispatched(MessageUpdated::class);

        $this->actingAs($admin)->deleteJson("/chat/messages/{$message->id}")
            ->assertNoContent();
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        Event::assertDispatched(MessageDeleted::class);
    }

    public function test_media_message_cannot_be_edited_but_can_be_deleted_with_its_file(): void
    {
        Event::fake([MessageSent::class, MessageUpdated::class, MessageDeleted::class]);
        Storage::fake('public');

        $alice = User::factory()->create();
        $local = User::factory()->create(['role' => 'local']);

        $response = $this->actingAs($alice)->post(
            "/chat/{$local->id}",
            ['type' => 'image', 'attachment' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg')],
            ['Accept' => 'application/json']
        )->assertCreated();

        $message = Message::findOrFail($response->json('id'));
        $path = $message->attachment_path;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($alice)->patchJson("/chat/messages/{$message->id}", ['message' => 'Caption'])
            ->assertForbidden();

        $this->actingAs($alice)->deleteJson("/chat/messages/{$message->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_user_can_forward_text_and_media_messages_to_another_user(): void
    {
        Event::fake([MessageSent::class, MessageRead::class]);
        Storage::fake('public');

        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $carol = User::factory()->create();
        $dave = User::factory()->create();

        $original = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Forward this',
        ]);

        $this->actingAs($dave)->postJson("/chat/messages/{$original->id}/forward", ['receiver_id' => $carol->id])
            ->assertForbidden();
        $this->actingAs($alice)->postJson("/chat/messages/{$original->id}/forward", ['receiver_id' => $alice->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('receiver_id');

        $this->actingAs($bob)->postJson("/chat/messages/{$original->id}/forward", ['receiver_id' => $carol->id])
            ->assertCreated()
            ->assertJsonPath('sender_id', $bob->id)
            ->assertJsonPath('receiver_id', $carol->id)
            ->assertJsonPath('message', 'Forward this');

        $upload = $this->actingAs($alice)->post(
            "/chat/{$bob->id}",
            ['type' => 'image', 'attachment' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg')],
            ['Accept' => 'application/json']
        )->assertCreated();

        $media = Message::findOrFail($upload->json('id'));
        $forward = $this->actingAs($alice)->postJson("/chat/messages/{$media->id}/forward", ['receiver_id' => $carol->id])
            ->assertCreated()
            ->assertJsonPath('type', 'image')
            ->assertJsonPath('receiver_id', $carol->id);

        $forwardedPath = $forward->json('attachment_path');
        $this->assertNotSame($media->attachment_path, $forwardedPath);
        Storage::disk('public')->assertExists($media->attachment_path);
        Storage::disk('public')->assertExists($forwardedPath);
        Event::assertDispatchedTimes(MessageSent::class, 3);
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
