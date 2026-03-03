<?php

namespace App\Repositories;

use App\Models\ChatRoom;
use Illuminate\Support\Collection;

class ChatRoomRepository
{
    public function findByParticipants(int $a, int $b): ?ChatRoom
    {
        return ChatRoom::query()
            ->whereHas('participants', fn ($q) => $q->where('users.id', $a))
            ->whereHas('participants', fn ($q) => $q->where('users.id', $b))
            ->withCount('participants')
            ->having('participants_count', '=', 2)
            ->first();
    }

    public function createWithParticipants(int $firstUserId, int $secondUserId): ChatRoom
    {
        $chatRoom = ChatRoom::create();
        $chatRoom->participants()->sync([$firstUserId, $secondUserId]);

        return $chatRoom;
    }

    public function listByParticipant(int $userId): Collection
    {
        return ChatRoom::query()
            ->whereHas('participants', fn ($q) => $q->where('users.id', $userId))
            ->with(['participants'])
            ->get();
    }

    public function findById(int $id): ?ChatRoom
    {
        return ChatRoom::find($id);
    }
}

