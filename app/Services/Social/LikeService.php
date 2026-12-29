<?php

namespace App\Services\Social;

use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostLiked;
use App\Services\Feed\HotScore;
use Illuminate\Support\Facades\DB;

class LikeService
{
    public function __construct(
        protected HotScore $hotScore,
    ) {}

    /**
     * @return array{active: bool, count: int}
     */
    public function like(User $user, Post $post): array
    {
        $created = DB::transaction(function () use ($user, $post): bool {
            $inserted = Like::query()->insertOrIgnore([
                'user_id' => $user->id,
                'post_id' => $post->id,
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                Post::whereKey($post->id)->increment('likes_count');
            }

            return $inserted > 0;
        });

        if ($created) {
            $this->hotScore->refresh($post->id);
        }

        if ($created && $post->user_id !== $user->id) {
            $post->author?->notify(new PostLiked($user, $post));
        }

        return [
            'active' => true,
            'count' => (int) Post::whereKey($post->id)->value('likes_count'),
        ];
    }

    /**
     * @return array{active: bool, count: int}
     */
    public function unlike(User $user, Post $post): array
    {
        $changed = DB::transaction(function () use ($user, $post): bool {
            $deleted = Like::query()
                ->where('user_id', $user->id)
                ->where('post_id', $post->id)
                ->delete();

            if ($deleted > 0) {
                Post::whereKey($post->id)
                    ->where('likes_count', '>', 0)
                    ->decrement('likes_count');
            }

            return $deleted > 0;
        });

        if ($changed) {
            $this->hotScore->refresh($post->id);
        }

        return [
            'active' => false,
            'count' => (int) Post::whereKey($post->id)->value('likes_count'),
        ];
    }
}
