<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use App\Repositories\ChatRoomRepository;
use App\Repositories\MessageRepository;
use App\Support\UserPresenter;

class MessageService
{
    public function __construct(
        private ChatRoomRepository $chatRooms,
        private MessageRepository $messages
    ) {
    }

    public function sendFirstMessage(User $sender, int $handymanId, string $messageText): ?array
    {
        if ($handymanId <= 0 || $messageText === '') {
            return null;
        }

        $chatRoom = $this->chatRooms->findByParticipants($sender->id, $handymanId);
        if (!$chatRoom) {
            $chatRoom = $this->chatRooms->createWithParticipants($sender->id, $handymanId);
        }

        $newMessage = $this->messages->create([
            'chat_room_id' => $chatRoom->id,
            'sender_id' => $sender->id,
            'message' => $messageText,
            'read' => false,
        ]);

        return [
            'message' => 'Poruka poslata.',
            'chatRoomId' => (string) $chatRoom->id,
            'newMessage' => $this->presentMessage($newMessage),
        ];
    }

    public function listConversations(int $userId): array
    {
        $rooms = $this->chatRooms->listByParticipant($userId);

        return $rooms->map(function ($room) use ($userId) {
            $last = $this->messages->findLastInRoom($room->id);
            $unread = $this->messages->countUnreadForRecipient($room->id, $userId);
            $other = $room->participants->first(fn (User $u) => (int) $u->id !== $userId);

            return [
                'user' => $other ? UserPresenter::present($other) : null,
                'chatRoomId' => (string) $room->id,
                'lastMessage' => $last?->message ?? '',
                'timestamp' => optional($last?->created_at)->toISOString(),
                'unreadCount' => $unread,
            ];
        })->values()->all();
    }

    public function sendMessage(User $sender, int $conversationId, string $messageText): array
    {
        if ($conversationId <= 0 || $messageText === '') {
            return ['error' => 'invalid_data'];
        }

        $chatRoom = $this->chatRooms->findById($conversationId);
        if (!$chatRoom) {
            return ['error' => 'chat_room_not_found'];
        }

        $newMessage = $this->messages->create([
            'chat_room_id' => $chatRoom->id,
            'sender_id' => $sender->id,
            'message' => $messageText,
            'read' => false,
        ]);

        return [
            'data' => [
                'message' => 'Poruka poslata.',
                'chatRoomId' => (string) $chatRoom->id,
                'newMessage' => $this->presentMessage($newMessage),
            ],
        ];
    }

    public function fetchMessages(int $conversationId): array
    {
        if ($conversationId <= 0) {
            return ['error' => 'conversation_missing'];
        }

        $chatRoom = $this->chatRooms->findById($conversationId);
        if (!$chatRoom) {
            return ['error' => 'chat_room_not_found'];
        }

        $messages = $this->messages->listByRoom($chatRoom->id)
            ->map(fn (Message $m) => $this->presentMessage($m))
            ->values()
            ->all();

        return ['data' => $messages];
    }

    private function presentMessage(Message $message): array
    {
        return [
            '_id' => (string) $message->id,
            'chatRoomId' => (string) $message->chat_room_id,
            'senderId' => [
                '_id' => (string) $message->sender_id,
                'name' => $message->sender?->username,
                'email' => $message->sender?->email,
            ],
            'message' => $message->message,
            'read' => (bool) $message->read,
            'createdAt' => optional($message->created_at)->toISOString(),
            'updatedAt' => optional($message->updated_at)->toISOString(),
        ];
    }
}

