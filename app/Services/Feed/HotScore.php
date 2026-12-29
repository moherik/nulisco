<?php

namespace App\Services\Feed;

use App\Models\Post;
use Carbon\CarbonInterface;

class HotScore
{
    /**
     * Weighted engagement of the post based on its counters.
     */
    public function engagement(Post $post): float
    {
        $weights = (array) config('nulisco.feed.weights', []);

        return (float) (
            ((int) $post->likes_count * (int) ($weights['like'] ?? 0))
            + ((int) $post->replies_count * (int) ($weights['reply'] ?? 0))
            + ((int) $post->reposts_count * (int) ($weights['repost'] ?? 0))
            + ((int) $post->quotes_count * (int) ($weights['quote'] ?? 0))
            + ((int) $post->bookmarks_count * (int) ($weights['bookmark'] ?? 0))
        );
    }

    /**
     * Time-decayed score of the post at the given moment.
     */
    public function score(Post $post, ?CarbonInterface $now = null): float
    {
        $engagement = $this->engagement($post);

        if ($engagement <= 0.0) {
            return 0.0;
        }

        $now ??= now();
        $gravity = (float) config('nulisco.feed.gravity', 1.5);
        $baseHours = (float) config('nulisco.feed.base_hours', 2);

        $ageSeconds = $post->created_at !== null
            ? max(0, $now->getTimestamp() - $post->created_at->getTimestamp())
            : 0;

        $ageHours = $ageSeconds / 3600;

        return round($engagement / (($ageHours + $baseHours) ** $gravity), 4);
    }

    /**
     * Recalculate and persist the stored score of the given post.
     */
    public function refresh(int $postId): void
    {
        $post = Post::query()
            ->withTrashed()
            ->select(['id', 'created_at', 'likes_count', 'replies_count', 'reposts_count', 'quotes_count', 'bookmarks_count'])
            ->find($postId);

        if ($post === null) {
            return;
        }

        Post::query()
            ->whereKey($postId)
            ->toBase()
            ->update(['hot_score' => $this->score($post)]);
    }
}
