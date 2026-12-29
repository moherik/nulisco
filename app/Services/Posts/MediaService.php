<?php

namespace App\Services\Posts;

use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

class MediaService
{
    /**
     * Store an uploaded image for the given post and generate its thumbnail.
     */
    public function store(Post $post, UploadedFile $file, int $position = 0): PostMedia
    {
        $disk = (string) config('nulisco.posts.media_disk', 'public');
        $extension = $this->extension($file);
        $base = 'posts/'.now()->format('Y/m').'/'.Str::lower((string) Str::ulid());
        $path = "{$base}.{$extension}";
        $thumbPath = "{$base}_thumb.webp";

        $width = null;
        $height = null;
        $thumbnail = null;

        try {
            $image = Image::read($file->getRealPath());
            $width = $image->width();
            $height = $image->height();
            $thumbnail = (string) $image
                ->scaleDown(width: (int) config('nulisco.posts.thumb_width', 720))
                ->toWebp(quality: 82);
        } catch (Throwable $e) {
            report($e);
        }

        $storage = Storage::disk($disk);
        $storage->put($path, (string) file_get_contents($file->getRealPath()), 'public');

        if ($thumbnail !== null) {
            $storage->put($thumbPath, $thumbnail, 'public');
        }

        return $post->media()->create([
            'disk' => $disk,
            'path' => $path,
            'thumb_path' => $thumbnail !== null ? $thumbPath : null,
            'mime_type' => $file->getMimeType() ?? 'image/'.$extension,
            'width' => $width,
            'height' => $height,
            'position' => $position,
        ]);
    }

    /**
     * Delete a media record together with its files.
     */
    public function delete(PostMedia $media): void
    {
        $this->deleteFiles($media);

        $media->delete();
    }

    /**
     * Remove both the original file and the thumbnail from storage.
     */
    public function deleteFiles(PostMedia $media): void
    {
        $storage = Storage::disk($media->disk);

        foreach (array_filter([$media->path, $media->thumb_path]) as $path) {
            try {
                $storage->delete($path);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    protected function extension(UploadedFile $file): string
    {
        $extension = Str::lower($file->extension() ?: $file->guessExtension() ?: 'jpg');

        return match ($extension) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            'gif' => 'gif',
            default => 'jpg',
        };
    }
}
