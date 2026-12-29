<?php

namespace App\Services\Social;

use App\Enums\TimelineEntryType;
use App\Models\Post;
use App\Models\Repost;
use App\Models\TimelineEntry;
use App\Models\User;
use App\Notifications\PostReposted;
use App\Services\Feed\HotScore;
use Illuminate\Support\Facades\DB;

class RepostService
{
    public function __construct(
        protected HotScore $hotScore,
    ) {}

    /**
     * @return array{active: bool, count: int}
     */
    public function repost(User $user, Post $post): array
    {
        $created = DB::transaction(function () use ($user, $post): bool {
            $inserted = Repost::query()->insertOrIgnore([
                'user_id' => $user->id,
                'post_id' => $post->id,
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                Post::whereKey($post->id)->increment('reposts_count');

                TimelineEntry::query()->insertOrIgnore([
                    'actor_id' => $user->id,
                    'post_id' => $post->id,
                    'type' => TimelineEntryType::Repost->value,
                    'created_at' => now(),
                ]);
            }

            return $inserted > 0;
        });

        if ($created) {
            $this->hotScore->refresh($post->id);
        }

        if ($created && $post->user_id !== $user->id) {
            $post->author?->notify(new PostReposted($user, $post));
        }

        return [
            'active' => true,
            'count' => (int) Post::whereKey($post->id)->value('reposts_count'),
        ];
    }

    /**
     * @return array{active: bool, count: int}
     */
    public function unrepost(User $user, Post $post): array
    {
        $changed = DB::transaction(function () use ($user, $post): bool {
            $deleted = Repost::query()
                ->where('user_id', $user->id)
                ->where('post_id', $post->id)
                ->delete();

            if ($deleted > 0) {
                Post::whereKey($post->id)
                    ->where('reposts_count', '>', 0)
                    ->decrement('reposts_count');

                TimelineEntry::query()
                    ->where('actor_id', $user->id)
                    ->where('post_id', $post->id)
                    ->where('type', TimelineEntryType::Repost->value)
                    ->delete();
            }

            return $deleted > 0;
        });

        if ($changed) {
            $this->hotScore->refresh($post->id);
        }

        return [
            'active' => false,
            'count' => (int) Post::whereKey($post->id)->value('reposts_count'),
        ];
    }
}
