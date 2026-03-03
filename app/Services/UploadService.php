<?php

namespace App\Services;

use App\Models\Album;
use App\Models\SinglePhoto;
use App\Models\User;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\File;

class UploadService
{
    public function __construct(
        private UploadRepository $uploads,
        private UserRepository $users
    ) {
    }

    public function uploadAvatar(User $user, mixed $file): ?string
    {
        if (!$file) {
            return null;
        }

        $base = public_path('uploads/'.$user->username.'/profile_pictures');
        File::ensureDirectoryExists($base);

        if ($user->profile_image && $user->profile_image !== 'false') {
            $oldPath = public_path(ltrim($user->profile_image, '/'));
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $filename = 'avatar-'.round(microtime(true) * 1000).'.'.$file->getClientOriginalExtension();
        $file->move($base, $filename);

        $path = '/uploads/'.$user->username.'/profile_pictures/'.$filename;
        $user->profile_image = $path;
        $this->users->save($user);

        return $path;
    }

    public function uploadAlbum(User $user, array $files, string $albumName, string $albumDescription): array
    {
        if (count($files) === 0) {
            return ['error' => 'no_files'];
        }

        if ($albumName === '') {
            $i = 1;
            do {
                $albumName = 'Album '.$i;
                $exists = File::exists(public_path('uploads/'.$user->username.'/'.$albumName));
                $i++;
            } while ($exists);
        }

        $uploadTime = now();
        $folder = public_path('uploads/'.$user->username.'/'.$albumName);
        File::ensureDirectoryExists($folder);

        $saved = [];
        foreach ($files as $file) {
            if (!is_object($file)) {
                continue;
            }
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $name = round(microtime(true) * 1000).'-'.random_int(100000000, 999999999).'.'.$ext;
            $file->move($folder, $name);
            $saved[] = [
                'filename' => $name,
                'path' => '/uploads/'.$user->username.'/'.$albumName.'/'.$name,
            ];
            usleep(1000);
        }

        $album = $this->uploads->createAlbum([
            'user_id' => $user->id,
            'album_name' => $albumName,
            'description' => $albumDescription,
            'upload_time' => $uploadTime,
        ]);

        foreach ($saved as $entry) {
            $this->uploads->createAlbumImage([
                'album_id' => $album->id,
                'path' => $entry['path'],
            ]);
        }

        $this->uploads->incrementUserPosts($user);

        return [
            'message' => 'Upload albuma uspesan',
            'albumId' => (string) $album->id,
            'albumName' => $albumName,
            'albumDescription' => $albumDescription,
            'uploadTime' => $uploadTime->toISOString(),
            'albumPath' => '/uploads/'.$user->username.'/'.$albumName,
            'files' => $saved,
        ];
    }

    public function albums(User $authUser, string $hostUsername): array
    {
        $username = $hostUsername !== '' ? $hostUsername : $authUser->username;
        $host = $this->users->findByUsername($username);
        if (!$host) {
            return [];
        }

        return $this->uploads->listAlbumsForUser($host->id)
            ->map(fn (Album $album) => [
                'albumId' => (string) $album->id,
                'name' => $album->album_name,
                'description' => $album->description,
                'uploadTime' => optional($album->upload_time)->toISOString(),
                'images' => $album->images->pluck('path')->values(),
            ])
            ->all();
    }

    public function uploadSinglePhoto(User $user, mixed $file, string $description): ?array
    {
        if (!$file) {
            return null;
        }

        $dir = public_path('uploads/'.$user->username.'/single-photos');
        File::ensureDirectoryExists($dir);

        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = round(microtime(true) * 1000).'-'.random_int(100000000, 999999999).'.'.$ext;
        $file->move($dir, $filename);

        $path = '/uploads/'.$user->username.'/single-photos/'.$filename;

        $photo = $this->uploads->createSinglePhoto([
            'user_id' => $user->id,
            'filename' => $filename,
            'path' => $path,
            'description' => $description,
            'upload_time' => now(),
        ]);

        $this->uploads->incrementUserPosts($user);

        return [
            'filename' => $filename,
            'path' => $path,
            'uploadTime' => $photo->upload_time->toISOString(),
            'description' => $photo->description ?? '',
        ];
    }

    public function singlePhotos(User $authUser, string $hostUsername): array
    {
        $username = $hostUsername !== '' ? $hostUsername : $authUser->username;
        $host = $this->users->findByUsername($username);
        if (!$host) {
            return [];
        }

        return $this->uploads->listSinglePhotosForUser($host->id)
            ->map(fn (SinglePhoto $photo) => [
                'filename' => $photo->filename,
                'path' => $photo->path,
                'uploadTime' => optional($photo->upload_time)->toISOString(),
                'description' => $photo->description ?? '',
            ])
            ->all();
    }
}

