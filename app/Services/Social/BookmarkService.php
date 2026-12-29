<?php

namespace App\Services\Social;

use App\Models\Bookmark;
use App\Models\Post;
use App\Models\User;
use App\Services\Feed\HotScore;
use Illuminate\Support\Facades\DB;

class BookmarkService
{
    public function __construct(
        protected HotScore $hotScore,
    ) {}

    /**
     * @return array{active: bool, count: int}
     */
    public function bookmark(User $user, Post $post): array
    {
        $created = DB::transaction(function () use ($user, $post): bool {
            $inserted = Bookmark::query()->insertOrIgnore([
                'user_id' => $user->id,
                'post_id' => $post->id,
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                Post::whereKey($post->id)->increment('bookmarks_count');
            }

            return $inserted > 0;
        });

        if ($created) {
            $this->hotScore->refresh($post->id);
        }

        return [
            'active' => true,
            'count' => (int) Post::whereKey($post->id)->value('bookmarks_count'),
        ];
    }

    /**
     * @return array{active: bool, count: int}
     */
    public function unbookmark(User $user, Post $post): array
    {
        $changed = DB::transaction(function () use ($user, $post): bool {
            $deleted = Bookmark::query()
                ->where('user_id', $user->id)
                ->where('post_id', $post->id)
                ->delete();

            if ($deleted > 0) {
                Post::whereKey($post->id)
                    ->where('bookmarks_count', '>', 0)
                    ->decrement('bookmarks_count');
            }

            return $deleted > 0;
        });

        if ($changed) {
            $this->hotScore->refresh($post->id);
        }

        return [
            'active' => false,
            'count' => (int) Post::whereKey($post->id)->value('bookmarks_count'),
        ];
    }
}
