<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function __construct(private UploadService $uploadService)
    {
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $file = $request->file('avatar');
        $path = $this->uploadService->uploadAvatar($user, $file);
        if (!$path) {
            return response()->json(['message' => 'Nema fajla'], 400);
        }

        return response()->json(['path' => $path]);
    }

    public function uploadAlbum(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $files = $request->file('images', []);

        if (empty($files)) {
            $files = $request->allFiles();
            $flat = [];
            foreach ($files as $f) {
                if (is_array($f)) {
                    foreach ($f as $one) {
                        $flat[] = $one;
                    }
                } else {
                    $flat[] = $f;
                }
            }
            $files = $flat;
        }

        $albumName = trim((string) $request->input('albumName', ''));
        $albumDescription = trim((string) $request->input('albumDescription', ''));
        $result = $this->uploadService->uploadAlbum($user, $files, $albumName, $albumDescription);
        if (($result['error'] ?? null) === 'no_files') {
            return response()->json(['message' => 'Nema fajlova za upload'], 400);
        }

        return response()->json($result);
    }

    public function albums(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->attributes->get('auth_user');
        $hostUsername = (string) $request->query('username', '');
        $albums = $this->uploadService->albums($authUser, $hostUsername);

        return response()->json($albums);
    }

    public function uploadSinglePhoto(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');
        $file = $request->file('photo');
        $photo = $this->uploadService->uploadSinglePhoto($user, $file, (string) $request->input('description', ''));
        if (!$photo) {
            return response()->json(['message' => 'Nema fajlova za upload'], 400);
        }

        return response()->json([
            'message' => 'Fotografija uspesno otpremljena',
            'files' => [$photo],
        ]);
    }

    public function singlePhotos(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->attributes->get('auth_user');
        $hostUsername = (string) $request->query('username', '');
        $photos = $this->uploadService->singlePhotos($authUser, $hostUsername);

        return response()->json($photos);
    }
}
