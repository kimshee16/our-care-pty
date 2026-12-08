<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_claim_reply_close_and_archive_a_visitor_chat(): void
    {
        $admin = User::factory()->create(['accounttype' => 'admin']);
        $secondAdmin = User::factory()->create(['accounttype' => 'admin']);
        $guest = ['_token' => 'support-chat-visitor', 'user' => null];
        $this->withSession($guest)->get('/')->assertOk()->assertSee('data-support-widget');
        $chat = $this->postJson('/support-chat', ['name' => 'Visitor', 'message' => 'I have a question.'])
            ->assertCreated()->assertJsonPath('chat.status', 'waiting')
            ->assertJsonPath('messages.0.body', 'I have a question.')->json('chat.id');
        $this->postJson('/support-chat', ['name' => 'Visitor', 'message' => 'Repeated start'])
            ->assertOk()->assertJsonPath('chat.id', $chat)->assertJsonCount(1, 'messages');

        $inbox = '/admin/chat-support';
        $transcript = "$inbox/conversations/$chat";
        $this->getJson("$inbox/queue")->assertForbidden();
        $this->withSession(['user' => ['id' => $admin->id, 'accounttype' => 'admin']]);
        $this->get($inbox)->assertOk()->assertSee('Chat Support')->assertSee('data-support-notification');
        $this->getJson("$inbox/queue")->assertExactJson(['count' => 1, 'latest_id' => $chat]);
        $this->getJson("$inbox/conversations?status=waiting")->assertJsonPath('chats.0.visitor_name', 'Visitor');
        $this->getJson($transcript)->assertNotFound();
        $this->postJson("$transcript/claim")->assertOk()->assertJsonPath('chat.status', 'active');
        $this->getJson("$inbox/queue")->assertJsonPath('count', 0);
        $this->getJson("$inbox/conversations?status=active")->assertJsonPath('chats.0.id', $chat);

        $this->withSession(['user' => ['id' => $secondAdmin->id, 'accounttype' => 'admin']]);
        $this->postJson("$transcript/claim")->assertConflict();
        $this->postJson("$transcript/messages", ['message' => 'Unassigned agent'])->assertNotFound();
        $this->getJson($transcript)->assertNotFound();

        $this->withSession(['user' => ['id' => $admin->id, 'accounttype' => 'admin']]);
        $reply = $this->postJson("$transcript/messages", ['message' => 'How can I help?'])
            ->assertOk()->assertJsonPath('messages.1.sender', 'agent')->json('messages.1.id');

        $this->withSession(['_token' => 'different-visitor', 'user' => null]);
        $this->getJson('/support-chat')->assertExactJson(['chat' => null, 'messages' => []]);
        $this->postJson("/support-chat/$chat/messages", ['message' => 'Different visitor'])->assertNotFound();

        $this->withSession($guest);
        $this->getJson('/support-chat')->assertJsonPath('messages.1.body', 'How can I help?');
        $this->postJson("/support-chat/$chat/messages?after=$reply", ['message' => 'Thank you.'])
            ->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Thank you.');
        $this->postJson("/support-chat/$chat/close")->assertOk()->assertJsonPath('chat.status', 'closed');
        $this->getJson('/support-chat')->assertJsonPath('chat.status', 'closed')->assertJsonCount(3, 'messages');
        $this->postJson("/support-chat/$chat/messages", ['message' => 'Late message'])->assertConflict();

        $this->withSession(['user' => ['id' => $admin->id, 'accounttype' => 'admin']]);
        $this->getJson($transcript)->assertJsonPath('chat.status', 'closed')->assertJsonCount(3, 'messages');
        $this->getJson("$inbox/conversations?status=closed")->assertJsonPath('chats.0.id', $chat);
        $this->getJson("$inbox/conversations?status=active")->assertJsonCount(0, 'chats');
        $this->postJson("$transcript/messages", ['message' => 'Late reply'])->assertConflict();

        $this->withSession($guest)->postJson('/support-chat', ['name' => 'Visitor', 'message' => 'Another question'])
            ->assertCreated()->assertJsonPath('chat.status', 'waiting')->assertJsonCount(1, 'messages');
        $this->assertDatabaseCount('support_chats', 2);
    }

    public function test_agent_can_end_a_chat_and_the_signed_in_visitor_sees_the_closed_status(): void
    {
        $client = User::factory()->create(['accounttype' => 'client']);
        $admin = User::factory()->create(['accounttype' => 'admin']);
        $visitor = ['id' => $client->id, 'accounttype' => 'client'];
        $this->withSession(['user' => $visitor])->getJson('/admin/chat-support/queue')->assertForbidden();
        $this->postJson('/support-chat', ['name' => ' ', 'message' => ' '])->assertUnprocessable();
        $chat = $this->postJson('/support-chat', ['name' => 'Client', 'message' => 'Question'])
            ->assertCreated()->json('chat.id');

        $this->withSession(['user' => ['id' => $admin->id, 'accounttype' => 'admin']]);
        $this->postJson("/admin/chat-support/conversations/$chat/claim")->assertOk();
        $closedAt = $this->postJson("/admin/chat-support/conversations/$chat/close")
            ->assertOk()->assertJsonPath('chat.status', 'closed')->json('chat.closed_at');
        $this->postJson("/admin/chat-support/conversations/$chat/close")->assertJsonPath('chat.closed_at', $closedAt);

        $this->withSession(['user' => $visitor, '_token' => 'new-session-token']);
        $this->getJson('/support-chat')->assertOk()->assertJsonPath('chat.closed_at', $closedAt);
    }
}
