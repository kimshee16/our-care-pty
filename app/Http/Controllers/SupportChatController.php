<?php

namespace App\Http\Controllers;

use App\Models\SupportChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportChatController extends Controller
{
    public function visitorChat(Request $request): JsonResponse
    {
        $chat = SupportChat::where('owner_key', $this->ownerKey($request))->latest('id')->first();

        return $this->conversation($request, $chat, resetCursor: (string) $chat?->id !== $request->query('chat'));
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $ownerKey = $this->ownerKey($request);

        $chat = DB::transaction(function () use ($ownerKey, $data) {
            $chat = SupportChat::createOrFirst(['open_owner_key' => $ownerKey], [
                'owner_key' => $ownerKey,
                'visitor_name' => $data['name'],
            ]);

            if ($chat->wasRecentlyCreated) {
                $chat->messages()->create(['sender' => 'visitor', 'body' => $data['message']]);
            }

            return $chat;
        });

        return $this->conversation($request, $chat, $chat->wasRecentlyCreated ? 201 : 200);
    }

    public function visitorReply(Request $request, int $chat): JsonResponse
    {
        return $this->reply($request, $chat, 'visitor');
    }

    public function visitorClose(Request $request, int $chat): JsonResponse
    {
        return $this->close($request, $chat, 'visitor');
    }

    public function inbox(Request $request): View
    {
        $this->agentId($request);

        return view('support-chat.inbox');
    }

    public function queue(Request $request): JsonResponse
    {
        $this->agentId($request);
        $waiting = SupportChat::whereNull('closed_at')->whereNull('agent_id');
        $summary = $waiting->selectRaw('COUNT(*) AS total, MAX(id) AS latest_id')->first();

        return response()->json(['count' => (int) $summary->total, 'latest_id' => (int) $summary->latest_id]);
    }

    public function listing(Request $request): JsonResponse
    {
        $agentId = $this->agentId($request);
        $data = $request->validate(['status' => ['required', 'in:waiting,active,closed']]);
        $query = match ($data['status']) {
            'waiting' => SupportChat::whereNull('closed_at')->whereNull('agent_id')->orderBy('id'),
            'active' => SupportChat::whereNull('closed_at')->where('agent_id', $agentId)->latest('id'),
            'closed' => SupportChat::whereNotNull('closed_at')->latest('closed_at')->latest('id'),
        };
        $page = $query->simplePaginate(20);

        return response()->json([
            'chats' => $page->getCollection()->map(fn (SupportChat $chat) => $this->summary($chat)),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function agentChat(Request $request, int $chat): JsonResponse
    {
        $agentId = $this->agentId($request);
        $conversation = SupportChat::findOrFail($chat);
        abort_unless($conversation->closed_at || (int) $conversation->agent_id === $agentId, 404);

        return $this->conversation($request, $conversation);
    }

    public function claim(Request $request, int $chat): JsonResponse
    {
        $agentId = $this->agentId($request);
        DB::transaction(function () use ($chat, $agentId) {
            $conversation = SupportChat::lockForUpdate()->findOrFail($chat);
            abort_if($conversation->closed_at || ($conversation->agent_id && (int) $conversation->agent_id !== $agentId),
                409, 'This chat is no longer available to claim.');
            $conversation->update(['agent_id' => $agentId]);
        });

        return $this->agentChat($request, $chat);
    }

    public function agentReply(Request $request, int $chat): JsonResponse
    {
        return $this->reply($request, $chat, 'agent');
    }

    public function agentClose(Request $request, int $chat): JsonResponse
    {
        return $this->close($request, $chat, 'agent');
    }

    private function reply(Request $request, int $id, string $sender): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $chat = DB::transaction(function () use ($request, $id, $sender, $data) {
            $chat = $this->lockParticipantChat($request, $id, $sender);
            abort_if($chat->closed_at, 409, 'This chat is closed.');
            $chat->messages()->create(['sender' => $sender, 'body' => $data['message']]);

            return $chat;
        });

        return $this->conversation($request, $chat);
    }

    private function close(Request $request, int $id, string $sender): JsonResponse
    {
        $chat = DB::transaction(function () use ($request, $id, $sender) {
            $chat = $this->lockParticipantChat($request, $id, $sender);
            if ($chat->closed_at === null) {
                $chat->update(['closed_at' => now(), 'open_owner_key' => null]);
            }

            return $chat;
        });

        return $this->conversation($request, $chat);
    }

    private function lockParticipantChat(Request $request, int $id, string $sender): SupportChat
    {
        $query = $sender === 'agent'
            ? SupportChat::where('agent_id', $this->agentId($request))
            : SupportChat::where('owner_key', $this->ownerKey($request));

        return $query->lockForUpdate()->findOrFail($id);
    }

    private function agentId(Request $request): int
    {
        $user = $request->session()->get('user');
        abort_unless(($user['accounttype'] ?? null) === 'admin' && ! empty($user['id']), 403);

        return (int) $user['id'];
    }

    private function ownerKey(Request $request): string
    {
        $userId = $request->session()->get('user.id');

        return $userId ? 'user:'.$userId : 'guest:'.hash('sha256', $request->session()->token());
    }

    private function summary(SupportChat $chat): array
    {
        return [
            'id' => $chat->id,
            'visitor_name' => $chat->visitor_name,
            'status' => $chat->status(),
            'created_at' => $chat->created_at->toISOString(),
            'closed_at' => $chat->closed_at?->toISOString(),
        ];
    }

    private function conversation(Request $request, ?SupportChat $chat, int $status = 200, bool $resetCursor = false): JsonResponse
    {
        $after = $resetCursor ? 0 : max(0, $request->integer('after'));
        $messages = $chat?->messages()->where('id', '>', $after)->orderBy('id')
            ->get(['id', 'sender', 'body', 'created_at']);

        return response()->json([
            'chat' => $chat ? $this->summary($chat) : null,
            'messages' => $messages ?? [],
        ], $status);
    }
}
