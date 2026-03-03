<?php

namespace App\Repositories;

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\SinglePhoto;
use App\Models\User;
use Illuminate\Support\Collection;

class UploadRepository
{
    public function createAlbum(array $data): Album
    {
        return Album::create($data);
    }

    public function createAlbumImage(array $data): AlbumImage
    {
        return AlbumImage::create($data);
    }

    public function createSinglePhoto(array $data): SinglePhoto
    {
        return SinglePhoto::create($data);
    }

    public function listAlbumsForUser(int $userId): Collection
    {
        return Album::query()
            ->where('user_id', $userId)
            ->with('images')
            ->orderByDesc('upload_time')
            ->get();
    }

    public function listSinglePhotosForUser(int $userId): Collection
    {
        return SinglePhoto::query()
            ->where('user_id', $userId)
            ->orderByDesc('upload_time')
            ->get();
    }

    public function incrementUserPosts(User $user): void
    {
        $user->posts_count = (int) $user->posts_count + 1;
        $user->save();
    }
}

