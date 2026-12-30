<?php

namespace App\Services\Posts;

use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Filesystem\FilesystemAdapter;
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
        $stored = $this->storeFile($file, 'posts');

        return $post->media()->create([
            ...$stored,
            'position' => $position,
        ]);
    }

    /**
     * Store an article cover image along with its thumbnail.
     *
     * @return array{disk: string, path: string, thumb_path: ?string}
     */
    public function storeCover(UploadedFile $file): array
    {
        $stored = $this->storeFile($file, 'posts/covers');

        return [
            'disk' => $stored['disk'],
            'path' => $stored['path'],
            'thumb_path' => $stored['thumb_path'],
        ];
    }

    /**
     * Store an image inserted directly into the editor body.
     *
     * @return array{url: string, width: ?int, height: ?int}
     */
    public function storeInline(UploadedFile $file): array
    {
        $stored = $this->storeFile($file, 'posts/inline', withThumbnail: false);

        return [
            'url' => $this->relativeUrl($stored['disk'], $stored['path']),
            'width' => $stored['width'],
            'height' => $stored['height'],
        ];
    }

    /**
     * Delete inline images embedded in an article body.
     */
    public function deleteInlineImages(?string $body): void
    {
        $this->deleteInlinePaths($this->inlinePaths($body));
    }

    /**
     * Delete inline images that existed in the previous body but are gone from the new one.
     */
    public function deleteRemovedInlineImages(?string $previousBody, ?string $currentBody): void
    {
        $removed = array_values(array_diff(
            $this->inlinePaths($previousBody),
            $this->inlinePaths($currentBody),
        ));

        $this->deleteInlinePaths($removed);
    }

    /**
     * Extract inline image paths embedded in a Markdown body.
     *
     * @return array<int, string>
     */
    public function inlinePaths(?string $body): array
    {
        if ($body === null || $body === '' || ! str_contains($body, 'posts/inline/')) {
            return [];
        }

        if (preg_match_all('#posts/inline/[A-Za-z0-9/_\-.]+#', $body, $matches) === 0) {
            return [];
        }

        return array_values(array_unique($matches[0]));
    }

    /**
     * @param  array<int, string>  $paths
     */
    protected function deleteInlinePaths(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $storage = Storage::disk((string) config('nulisco.posts.media_disk', 'public'));

        foreach ($paths as $path) {
            try {
                $storage->delete($path);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Delete an article cover image and its thumbnail.
     */
    public function deleteCoverFiles(?string $path, ?string $thumbPath = null, ?string $disk = null): void
    {
        $storage = Storage::disk($disk ?? (string) config('nulisco.posts.media_disk', 'public'));

        foreach (array_filter([$path, $thumbPath]) as $item) {
            try {
                $storage->delete($item);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Store an uploaded image under the given directory prefix and build its thumbnail.
     *
     * @return array{disk: string, path: string, thumb_path: ?string, mime_type: string, width: ?int, height: ?int}
     */
    protected function storeFile(UploadedFile $file, string $prefix, bool $withThumbnail = true): array
    {
        $disk = (string) config('nulisco.posts.media_disk', 'public');
        $extension = $this->extension($file);
        $base = trim($prefix, '/').'/'.now()->format('Y/m').'/'.Str::lower((string) Str::ulid());
        $path = "{$base}.{$extension}";
        $thumbPath = "{$base}_thumb.webp";

        $width = null;
        $height = null;
        $thumbnail = null;

        try {
            $image = Image::read($file->getRealPath());
            $width = $image->width();
            $height = $image->height();

            if ($withThumbnail) {
                $thumbnail = (string) $image
                    ->scaleDown(width: (int) config('nulisco.posts.thumb_width', 720))
                    ->toWebp(quality: 82);
            }
        } catch (Throwable $e) {
            report($e);
        }

        $storage = Storage::disk($disk);
        $storage->put($path, (string) file_get_contents($file->getRealPath()), 'public');

        if ($thumbnail !== null) {
            $storage->put($thumbPath, $thumbnail, 'public');
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'thumb_path' => $thumbnail !== null ? $thumbPath : null,
            'mime_type' => $file->getMimeType() ?? 'image/'.$extension,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Build a host-agnostic URL so stored Markdown stays portable across domains.
     */
    protected function relativeUrl(string $disk, string $path): string
    {
        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($disk);
        $url = $storage->url($path);
        $base = rtrim((string) config('app.url'), '/');

        if ($base !== '' && str_starts_with($url, $base)) {
            return substr($url, strlen($base));
        }

        return $url;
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
