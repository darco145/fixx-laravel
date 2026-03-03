<?php

namespace App\Repositories;

use App\Models\Message;
use Illuminate\Support\Collection;

class MessageRepository
{
    public function create(array $data): Message
    {
        return Message::create($data);
    }

    public function findLastInRoom(int $chatRoomId): ?Message
    {
        return Message::query()
            ->where('chat_room_id', $chatRoomId)
            ->orderByDesc('created_at')
            ->first();
    }

    public function countUnreadForRecipient(int $chatRoomId, int $recipientId): int
    {
        return Message::query()
            ->where('chat_room_id', $chatRoomId)
            ->where('sender_id', '!=', $recipientId)
            ->where('read', false)
            ->count();
    }

    public function listByRoom(int $chatRoomId): Collection
    {
        return Message::query()
            ->where('chat_room_id', $chatRoomId)
            ->orderBy('created_at')
            ->with('sender')
            ->get();
    }
}

