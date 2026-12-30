<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Services\Posts\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CleanupMedia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'media:cleanup
                            {--dry-run : Tampilkan file yang akan dihapus tanpa menghapusnya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus file media yatim yang tidak lagi direferensikan oleh postingan atau avatar';

    /**
     * Execute the console command.
     */
    public function handle(MediaService $media): int
    {
        $disk = (string) config('nulisco.posts.media_disk', 'public');
        $storage = Storage::disk($disk);
        $dryRun = (bool) $this->option('dry-run');

        $minAgeMinutes = (int) config('nulisco.media.cleanup_min_age_minutes', 60);
        $cutoff = now()->subMinutes($minAgeMinutes)->getTimestamp();

        $keep = $this->referencedPaths($media);

        $deleted = 0;
        $skipped = 0;

        foreach ($storage->allFiles() as $path) {
            if (isset($keep[$path])) {
                continue;
            }

            $lastModified = $storage->lastModified($path);

            if ($lastModified !== false && $lastModified > $cutoff) {
                $skipped++;

                continue;
            }

            $deleted++;

            if ($dryRun) {
                continue;
            }

            try {
                $storage->delete($path);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->components->info($dryRun
            ? "{$deleted} file yatim akan dihapus ({$skipped} dilewati karena masih baru)."
            : "{$deleted} file yatim dihapus ({$skipped} dilewati karena masih baru).");

        return self::SUCCESS;
    }

    /**
     * Every file path still referenced by posts, media records, or avatars.
     *
     * Soft-deleted posts are included so their files survive a restore.
     *
     * @return array<string, true>
     */
    protected function referencedPaths(MediaService $media): array
    {
        $paths = [];

        foreach (PostMedia::query()->get(['path', 'thumb_path']) as $item) {
            if ($item->path !== null) {
                $paths[$item->path] = true;
            }

            if ($item->thumb_path !== null) {
                $paths[$item->thumb_path] = true;
            }
        }

        foreach (Post::withTrashed()->get(['cover_path', 'cover_thumb_path', 'body']) as $post) {
            if ($post->cover_path !== null) {
                $paths[$post->cover_path] = true;
            }

            if ($post->cover_thumb_path !== null) {
                $paths[$post->cover_thumb_path] = true;
            }

            foreach ($media->inlinePaths($post->body) as $path) {
                $paths[$path] = true;
            }
        }

        foreach (User::query()->whereNotNull('avatar_path')->pluck('avatar_path') as $path) {
            $paths[(string) $path] = true;
        }

        return $paths;
    }
}
