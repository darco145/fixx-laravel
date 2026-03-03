<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\HandymanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HandymenController extends Controller
{
    public function __construct(private HandymanService $handymanService)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $professionId = (string) $request->query('profession_id', '');
        $authUser = $request->attributes->get('auth_user');

        /** @var User|null $authUser */
        $handymen = $this->handymanService->list($professionId, $authUser);

        return response()->json(['handymenList' => $handymen]);
    }

    public function detailSearch(Request $request): JsonResponse
    {
        $professionId = (string) $request->query('profession_id', '');
        if ($professionId === '') {
            return response()->json(['message' => 'ID profesije je obavezan.'], 400);
        }

        $authUser = $request->attributes->get('auth_user');

        /** @var User|null $authUser */
        $sorted = $this->handymanService->detailSearch($professionId, $authUser, [
            'country' => $request->query('country', ''),
            'city' => $request->query('city', ''),
            'area' => $request->query('area', ''),
            'experience' => $request->query('experience', ''),
            'priceMin' => $request->query('priceMin'),
            'priceMax' => $request->query('priceMax'),
        ]);

        return response()->json(['handymenList' => $sorted ?? []]);
    }

    public function setProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'fullName' => ['required', 'string'],
            'phone' => ['required', 'string'],
            'avatar' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'workingHours' => ['nullable', 'string'],
            'pricePerHour' => ['nullable', 'numeric'],
            'experience' => ['nullable', 'string'],
        ]);

        $result = $this->handymanService->setProfile($user, $validated);
        if (($result['error'] ?? null) === 'invalid_full_name') {
            return response()->json(['message' => 'Ime i prezime treba da sadrzi najmanje dve reci.'], 400);
        }
        if (($result['error'] ?? null) === 'invalid_phone') {
            return response()->json(['message' => 'Telefon mora pocinjati sa +381, +387, +385, +382 ili +389 i imati minimum 8 cifara.'], 400);
        }

        return response()->json(['userProfile' => $result['data']]);
    }

    public function listByCategory(Request $request): JsonResponse
    {
        $category = (string) $request->query('category', '');
        $authUser = $request->attributes->get('auth_user');

        /** @var User|null $authUser */
        $handymen = $this->handymanService->listByCategory($category, $authUser);

        return response()->json(['handymanList' => $handymen]);
    }

    public function getUserByUsername(Request $request): JsonResponse
    {
        $username = (string) $request->query('username', '');

        $user = $this->handymanService->getUserByUsername($username);
        if (!$user) {
            return response()->json(['message' => 'Korisnik nije pronadjen'], 404);
        }

        return response()->json(['user' => $user]);
    }
}
