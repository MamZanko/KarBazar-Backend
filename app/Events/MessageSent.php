<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        $this->message->load('sender:id,name,username,avatar_url');

        return [
            'id'              => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'body'            => $this->message->body,
            'file_url'        => $this->message->file_full_url,
            'file_type'       => $this->message->file_type,
            'file_name'       => $this->message->file_name,
            'sender' => [
                'id'         => $this->message->sender->id,
                'name'       => $this->message->sender->name,
                'username'   => $this->message->sender->username,
                'avatar_url' => $this->message->sender->avatar_full_url,
            ],
            'created_at' => $this->message->created_at->toISOString(),
        ];
    }
}
