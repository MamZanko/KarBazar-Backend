<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MessageController extends ApiController
{
    /**
     * GET /conversations — list conversations for authenticated user
     */
    public function conversations(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $conversations = Conversation::where('participant_1_id', $userId)
            ->orWhere('participant_2_id', $userId)
            ->with([
                'participant1:id,name,username,avatar_url',
                'participant2:id,name,username,avatar_url',
                'messages' => fn ($q) => $q->latest()->limit(1),
            ])
            ->withCount(['messages as unread_count' => function ($q) use ($userId) {
                $q->where('sender_id', '!=', $userId)->where('is_read', false);
            }])
            ->orderByDesc('last_message_at')
            ->paginate(20);

        $conversations->getCollection()->transform(function ($conv) use ($userId) {
            $other = $conv->getOtherParticipant($userId);
            $lastMsg = $conv->messages->first();

            return [
                'id' => $conv->id,
                'other_participant' => [
                    'id'         => $other->id,
                    'name'       => $other->name,
                    'username'   => $other->username,
                    'avatar_url' => $other->avatar_full_url,
                ],
                'last_message' => $lastMsg ? [
                    'body'       => $lastMsg->body,
                    'sender_id'  => $lastMsg->sender_id,
                    'created_at' => $lastMsg->created_at->toISOString(),
                    'has_file'   => !empty($lastMsg->file_url),
                ] : null,
                'unread_count'    => $conv->unread_count,
                'last_message_at' => $conv->last_message_at?->toISOString(),
            ];
        });

        return $this->paginated($conversations, 'Conversations retrieved');
    }

    /**
     * GET /conversations/{id}/messages — list messages in a conversation
     */
    public function messages(string $conversationId, Request $request): JsonResponse
    {
        $conv = Conversation::findOrFail($conversationId);

        if (!$conv->hasParticipant($request->user()->id)) {
            return $this->error('Unauthorized', 403);
        }

        $messages = Message::where('conversation_id', $conv->id)
            ->with('sender:id,name,username,avatar_url')
            ->orderByDesc('created_at')
            ->paginate(30);

        // Mark unread messages as read
        Message::where('conversation_id', $conv->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $messages->getCollection()->transform(fn ($m) => $this->formatMessage($m));

        return $this->paginated($messages, 'Messages retrieved');
    }

    /**
     * POST /conversations — start or get existing conversation
     */
    public function startConversation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_id' => ['required', 'exists:users,id'],
        ]);

        $userId = $request->user()->id;
        $recipientId = $validated['recipient_id'];

        if ($userId == $recipientId) {
            return $this->error('You cannot start a conversation with yourself', 422);
        }

        // Find existing or create new
        $conversation = Conversation::findBetween($userId, $recipientId);

        if (!$conversation) {
            $conversation = Conversation::create([
                'participant_1_id' => min($userId, $recipientId),
                'participant_2_id' => max($userId, $recipientId),
                'last_message_at'  => now(),
            ]);
        }

        $conversation->load([
            'participant1:id,name,username,avatar_url',
            'participant2:id,name,username,avatar_url',
        ]);

        $other = $conversation->getOtherParticipant($userId);

        return $this->success([
            'id' => $conversation->id,
            'other_participant' => [
                'id'         => $other->id,
                'name'       => $other->name,
                'username'   => $other->username,
                'avatar_url' => $other->avatar_full_url,
            ],
        ], 'Conversation ready');
    }

    /**
     * POST /conversations/{id}/messages — send a message
     */
    public function sendMessage(string $conversationId, Request $request): JsonResponse
    {
        $conv = Conversation::findOrFail($conversationId);

        if (!$conv->hasParticipant($request->user()->id)) {
            return $this->error('Unauthorized', 403);
        }

        $validated = $request->validate([
            'body' => ['required_without:file', 'nullable', 'string', 'max:5000'],
            'file' => ['required_without:body', 'nullable', 'file', 'max:10240', 'mimes:jpeg,jpg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip,rar,txt,csv'], // 10MB, safe types only
        ]);

        $fileData = [];
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());

            $fileType = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) ? 'image' : 'zip';

            $path = $file->store('messages', 'public');
            $fileData = [
                'file_url'  => $path,
                'file_type' => $fileType,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
            ];
        }

        $message = Message::create(array_merge([
            'conversation_id' => $conv->id,
            'sender_id'       => $request->user()->id,
            'body'            => $validated['body'] ?? null,
        ], $fileData));

        // Update conversation timestamp
        $conv->update(['last_message_at' => now()]);

        $message->load('sender:id,name,username,avatar_url');

        // Broadcast to conversation channel
        broadcast(new MessageSent($message))->toOthers();

        return $this->success($this->formatMessage($message), 'Message sent', 201);
    }

    /**
     * PUT /messages/{id}/read — mark a single message as read
     */
    public function markRead(string $id, Request $request): JsonResponse
    {
        $message = Message::findOrFail($id);
        $conv = Conversation::findOrFail($message->conversation_id);

        if (!$conv->hasParticipant($request->user()->id)) {
            return $this->error('Unauthorized', 403);
        }

        if ($message->sender_id === $request->user()->id) {
            return $this->error('Cannot mark your own message as read', 422);
        }

        $message->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return $this->success(null, 'Message marked as read');
    }

    /**
     * GET /conversations/unread-count — total unread messages (single query)
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $count = Message::whereHas('conversation', function ($q) use ($userId) {
                $q->where('participant_1_id', $userId)
                  ->orWhere('participant_2_id', $userId);
            })
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->count();

        return $this->success(['unread_count' => $count]);
    }

    private function formatMessage(Message $m): array
    {
        return [
            'id'        => $m->id,
            'body'      => $m->body,
            'file_url'  => $m->file_full_url,
            'file_type' => $m->file_type,
            'file_name' => $m->file_name,
            'file_size' => $m->file_size,
            'is_read'   => $m->is_read,
            'read_at'   => $m->read_at?->toISOString() ?? null,
            'sender'    => $m->relationLoaded('sender') ? [
                'id'         => $m->sender->id,
                'name'       => $m->sender->name,
                'username'   => $m->sender->username,
                'avatar_url' => $m->sender->avatar_full_url,
            ] : null,
            'created_at' => $m->created_at?->toISOString(),
        ];
    }
}
