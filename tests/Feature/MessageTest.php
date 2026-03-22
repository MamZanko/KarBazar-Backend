<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Tests\TestCase;

class MessageTest extends TestCase
{
    // ── Start Conversation ─────────────────────────────────

    public function test_user_can_start_conversation(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $response = $this->actingAs($user1)->postJson('/api/v1/conversations', [
            'recipient_id' => $user2->id,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['id', 'other_participant']]);

        $this->assertDatabaseHas('conversations', [
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
        ]);
    }

    public function test_starting_existing_conversation_returns_same(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        // Start first
        $r1 = $this->actingAs($user1)->postJson('/api/v1/conversations', [
            'recipient_id' => $user2->id,
        ]);

        // Start again
        $r2 = $this->actingAs($user1)->postJson('/api/v1/conversations', [
            'recipient_id' => $user2->id,
        ]);

        $this->assertEquals($r1->json('data.id'), $r2->json('data.id'));
    }

    public function test_cannot_start_conversation_with_self(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->postJson('/api/v1/conversations', [
            'recipient_id' => $user->id,
        ]);

        $response->assertStatus(422);
    }

    // ── Send Message ───────────────────────────────────────

    public function test_user_can_send_message(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        $response = $this->actingAs($user1)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'body' => 'Hello, I need your services!',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id,
            'sender_id'       => $user1->id,
            'body'            => 'Hello, I need your services!',
        ]);
    }

    public function test_non_participant_cannot_send_message(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();
        $stranger = $this->createClient();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        $response = $this->actingAs($stranger)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'body' => 'Trying to snoop',
        ]);

        $response->assertStatus(403);
    }

    // ── List Messages ──────────────────────────────────────

    public function test_participant_can_view_messages(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $user1->id,
            'body'            => 'Message 1',
        ]);
        Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $user2->id,
            'body'            => 'Message 2',
        ]);

        $response = $this->actingAs($user1)->getJson("/api/v1/conversations/{$conv->id}/messages");

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ── Mark Read ──────────────────────────────────────────

    public function test_can_mark_message_as_read(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $user2->id,
            'body'            => 'Please read me',
            'is_read'         => false,
        ]);

        $response = $this->actingAs($user1)->putJson("/api/v1/messages/{$message->id}/read");

        $response->assertOk();
        $this->assertTrue($message->fresh()->is_read);
    }

    public function test_cannot_mark_own_message_as_read(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $user1->id,
            'body'            => 'My own message',
            'is_read'         => false,
        ]);

        $response = $this->actingAs($user1)->putJson("/api/v1/messages/{$message->id}/read");

        $response->assertStatus(422);
    }

    // ── Conversations List ─────────────────────────────────

    public function test_user_can_list_conversations(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();
        $user3 = $this->createBusiness();

        Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);
        Conversation::create([
            'participant_1_id' => min($user1->id, $user3->id),
            'participant_2_id' => max($user1->id, $user3->id),
            'last_message_at'  => now(),
        ]);

        $response = $this->actingAs($user1)->getJson('/api/v1/conversations');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ── Unread Count ───────────────────────────────────────

    public function test_unread_count(): void
    {
        $user1 = $this->createClient();
        $user2 = $this->createBusiness();

        $conv = Conversation::create([
            'participant_1_id' => min($user1->id, $user2->id),
            'participant_2_id' => max($user1->id, $user2->id),
            'last_message_at'  => now(),
        ]);

        // 2 unread messages from user2
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $user2->id, 'body' => 'Unread 1', 'is_read' => false]);
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $user2->id, 'body' => 'Unread 2', 'is_read' => false]);
        // 1 read message
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $user2->id, 'body' => 'Read', 'is_read' => true]);

        $response = $this->actingAs($user1)->getJson('/api/v1/conversations/unread-count');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['unread_count' => 2]]);
    }
}
