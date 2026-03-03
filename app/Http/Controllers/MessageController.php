<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private MessageService $messageService)
    {
    }

    public function sendFirstMessage(Request $request): JsonResponse
    {
        /** @var User $sender */
        $sender = $request->attributes->get('auth_user');
        $handymanId = (int) $request->input('handymanId');
        $messageText = trim((string) $request->input('message', ''));

        $data = $this->messageService->sendFirstMessage($sender, $handymanId, $messageText);
        if (!$data) {
            return response()->json(['message' => 'Nedostaju podaci.'], 400);
        }

        return response()->json($data, 201);
    }

    public function listConversations(Request $request): JsonResponse
    {
        $userId = (int) $request->query('user_id');
        $conversations = $this->messageService->listConversations($userId);

        return response()->json($conversations, 201);
    }

    public function sendMessage(Request $request): JsonResponse
    {
        /** @var User $sender */
        $sender = $request->attributes->get('auth_user');
        $conversationId = (int) $request->input('conversationId');
        $messageText = trim((string) $request->input('message', ''));

        $result = $this->messageService->sendMessage($sender, $conversationId, $messageText);
        if (($result['error'] ?? null) === 'invalid_data') {
            return response()->json(['message' => 'Nedostaju podaci.'], 400);
        }
        if (($result['error'] ?? null) === 'chat_room_not_found') {
            return response()->json(['message' => 'Chat soba nije pronadjena.'], 404);
        }

        return response()->json($result['data'], 201);
    }

    public function fetchMessages(Request $request): JsonResponse
    {
        $conversationId = (int) $request->query('conversationId');
        $result = $this->messageService->fetchMessages($conversationId);

        if (($result['error'] ?? null) === 'conversation_missing') {
            return response()->json(['message' => 'Nedostaje konverzacija.'], 400);
        }
        if (($result['error'] ?? null) === 'chat_room_not_found') {
            return response()->json(['message' => 'Chat soba nije pronadjena.'], 404);
        }

        return response()->json($result['data'], 201);
    }
}
