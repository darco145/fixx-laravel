<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private SettingsService $settingsService)
    {
    }

    public function editInfo(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $info = (string) $request->input('info', '');
        $newInfo = (string) $request->input('newInfo', '');

        $updated = $this->settingsService->editInfo($user, $info, $newInfo);

        return response()->json(['result' => $updated], 201);
    }

    public function disableInfoShow(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $info = (string) $request->input('info', '');

        $updated = $this->settingsService->disableInfoShow($user, $info);

        return response()->json(['result' => $updated], 201);
    }
}
