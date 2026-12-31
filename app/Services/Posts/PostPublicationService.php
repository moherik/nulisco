<?php

namespace App\Services\Posts;

use App\Enums\TimelineEntryType;
use App\Jobs\NotifyMentions;
use App\Models\Post;
use App\Models\Tag;
use App\Models\TimelineEntry;
use App\Models\User;
use App\Notifications\PostQuoted;
use App\Services\Feed\HotScore;
use Illuminate\Support\Facades\DB;

class PostPublicationService
{
    public function __construct(
        protected HotScore $hotScore,
    ) {}

    /**
     * Apply the public-facing side effects of an article becoming published.
     */
    public function apply(Post $post): void
    {
        if ($post->isReply()) {
            return;
        }

        $firstPublication = $post->published_at === null;

        DB::transaction(function () use ($post, $firstPublication): void {
            User::whereKey($post->user_id)->increment('posts_count');

            if ($post->quoted_post_id !== null) {
                Post::whereKey($post->quoted_post_id)->increment('quotes_count');
                $this->hotScore->refresh($post->quoted_post_id);
            }

            TimelineEntry::query()->insertOrIgnore([
                'actor_id' => $post->user_id,
                'post_id' => $post->id,
                'type' => TimelineEntryType::Post->value,
                'created_at' => now(),
            ]);

            if ($firstPublication) {
                $post->forceFill(['published_at' => now()])->saveQuietly();
            }

            $this->refreshTagCounts($post);
        });

        if (! $firstPublication) {
            return;
        }

        $author = User::find($post->user_id);
        $excluded = [$post->user_id];

        if ($post->quoted_post_id !== null) {
            $quoted = Post::with('author')->find($post->quoted_post_id);

            if ($quoted !== null && $quoted->user_id !== $post->user_id) {
                $excluded[] = $quoted->user_id;

                if ($author !== null) {
                    $quoted->author?->notify(new PostQuoted($author, $post));
                }
            }
        }

        if ($author !== null && str_contains((string) $post->body, '@')) {
            NotifyMentions::dispatch($post->id, array_values(array_unique($excluded)));
        }
    }

    /**
     * Remove the public-facing side effects when an article is unpublished.
     */
    public function revert(Post $post): void
    {
        if ($post->isReply()) {
            return;
        }

        DB::transaction(function () use ($post): void {
            User::whereKey($post->user_id)
                ->where('posts_count', '>', 0)
                ->decrement('posts_count');

            if ($post->quoted_post_id !== null) {
                Post::whereKey($post->quoted_post_id)
                    ->where('quotes_count', '>', 0)
                    ->decrement('quotes_count');

                $this->hotScore->refresh($post->quoted_post_id);
            }

            $this->refreshTagCounts($post);
        });
    }

    public function refreshTagCounts(Post $post): void
    {
        $this->refreshTagCountsForTags($post->tags()->pluck('tags.id')->all());
    }

    /**
     * @param  array<int, int|string>  $tagIds
     */
    public function refreshTagCountsForTags(array $tagIds): void
    {
        foreach (array_unique($tagIds) as $tagId) {
            $count = Post::query()
                ->published()
                ->whereHas('tags', fn ($query) => $query->where('tags.id', $tagId))
                ->count();

            Tag::whereKey($tagId)->update(['posts_count' => $count]);
        }
    }
}
