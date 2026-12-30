<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

class AvatarService
{
    /**
     * Replace or remove the avatar of the given user.
     */
    public function replace(User $user, ?UploadedFile $file = null, bool $remove = false): void
    {
        $previous = $user->avatar_path;

        if ($file !== null) {
            $user->forceFill(['avatar_path' => $this->store($file)])->save();

            $this->delete($previous);

            return;
        }

        if ($remove && $previous !== null) {
            $user->forceFill(['avatar_path' => null])->save();

            $this->delete($previous);
        }
    }

    /**
     * Store an uploaded avatar as a square WebP image.
     */
    public function store(UploadedFile $file): string
    {
        $disk = $this->disk();
        $size = (int) config('nulisco.profile.avatar_size', 400);
        $path = 'avatars/'.now()->format('Y/m').'/'.Str::lower((string) Str::ulid()).'.webp';

        $contents = null;

        try {
            $contents = (string) Image::read($file->getRealPath())
                ->cover($size, $size)
                ->toWebp(quality: 82);
        } catch (Throwable $e) {
            report($e);
        }

        Storage::disk($disk)->put(
            $path,
            $contents ?? (string) file_get_contents($file->getRealPath()),
            'public',
        );

        return $path;
    }

    /**
     * Delete an avatar file from storage.
     */
    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        try {
            Storage::disk($this->disk())->delete($path);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function disk(): string
    {
        return (string) config('nulisco.posts.media_disk', 'public');
    }
}
