<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    public function register(Request $request): JsonResponse
    {
        Log::info('register hit', $request->all());
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:majstor,korisnik'],
            'termsAccepted' => ['required', 'boolean'],
        ]);

        return response()->json($this->authService->register($validated), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $result = $this->authService->login($validated);
        if (($result['error'] ?? null) === 'not_found') {
            return response()->json(['message' => 'Korisnik nije pronadjen'], 400);
        }
        if (($result['error'] ?? null) === 'wrong_password') {
            return response()->json(['message' => 'Pogresna lozinka'], 400);
        }

        return response()->json($result['data'], 201);
    }

    public function setLocation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'country' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'district' => ['nullable', 'string'],
        ]);

        $location = $this->authService->setLocation($user, $validated);

        return response()->json(['userLocation' => ['userLocation' => $location]], 201);
    }

    public function setProfession(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'category' => ['nullable', 'string'],
            'subcategory' => ['nullable', 'string'],
            'profession' => ['nullable', 'string'],
        ]);

        $profession = $this->authService->setProfession($user, $validated);

        return response()->json(['userProfession' => ['userProfession' => $profession]], 201);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');

        return response()->json(['user' => $this->authService->presentUser($user)]);
    }

    public function verify(): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function setShowInformations(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $show = (bool) $request->boolean('show');
        $result = $this->authService->setShowInformations($user, $show);

        return response()->json(['result' => ['result' => $result]], 201);
    }
}
