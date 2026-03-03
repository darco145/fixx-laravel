<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function createCheckoutSession(Request $request): JsonResponse
    {
        $plan = (string) $request->input('plan', '');
        $session = $this->paymentService->createCheckoutSession($plan);
        if (!$session) {
            return response()->json(['error' => 'Invalid plan selected'], 400);
        }

        return response()->json($session);
    }

    public function webhook(): JsonResponse
    {
        return response()->json(['received' => true]);
    }

    public function confirmSponsorship(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $this->paymentService->confirmSponsorship($user);

        return response()->json(['success' => true]);
    }
}
