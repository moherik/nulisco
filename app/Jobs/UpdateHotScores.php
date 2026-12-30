<?php

namespace App\Jobs;

use App\Models\Post;
use App\Services\Feed\HotScore;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateHotScores implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Recalculate the stored hot score of recent top-level posts.
     */
    public function handle(HotScore $hotScore): void
    {
        $windowDays = (int) config('nulisco.feed.hot_window_days', 7);
        $since = now()->subDays($windowDays);

        Post::query()
            ->published()
            ->topLevel()
            ->where('created_at', '>=', $since)
            ->chunkById(500, function ($posts) use ($hotScore): void {
                foreach ($posts as $post) {
                    $hotScore->refresh($post->id);
                }
            });
    }
}
