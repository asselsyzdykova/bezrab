<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_send_message(): void
    {
        $sender = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $receiver = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($sender);

        $response = $this->postJson('/api/messages', [
            'receiver_id' => $receiver->id,
            'body' => 'Hello, this is a test message',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Hello, this is a test message',
        ]);
    }

    public function test_message_is_empty_validation(): void
    {
        $sender = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $receiver = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($sender);

        $response = $this->postJson('/api/messages', [
            'receiver_id' => $receiver->id,
            'body' => '',
        ]);

        $response->assertStatus(422);
    }

    public function test_user_can_fetch_messages_with_another_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Message::create([
            'sender_id' => $user1->id,
            'receiver_id' => $user2->id,
            'body' => 'Test message 1',
        ]);

        Message::create([
            'sender_id' => $user2->id,
            'receiver_id' => $user1->id,
            'body' => 'Test message 2',
        ]);

        Sanctum::actingAs($user1);

        $response = $this->getJson("/api/messages/{$user2->id}");

        $response->assertStatus(200);
        $response->assertJsonCount(2);
    }

    public function test_messages_are_marked_as_read(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $message = Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Test message',
            'is_read' => false,
        ]);

        Sanctum::actingAs($receiver);

        $response = $this->postJson("/api/messages/{$sender->id}/read");

        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_send_message(): void
    {
        $receiver = User::factory()->create();

        $response = $this->postJson('/api/messages', [
            'receiver_id' => $receiver->id,
            'body' => 'Unauthorized message',
        ]);

        $response->assertStatus(401);
    }
}
