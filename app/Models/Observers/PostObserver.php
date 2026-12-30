<?php

namespace App\Models\Observers;

use App\Enums\TimelineEntryType;
use App\Jobs\NotifyMentions;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Tag;
use App\Models\TimelineEntry;
use App\Models\User;
use App\Notifications\PostQuoted;
use App\Notifications\PostReplied;
use App\Services\Feed\HotScore;
use App\Services\Posts\MediaService;
use Illuminate\Database\Eloquent\Builder;

class PostObserver
{
    public function created(Post $post): void
    {
        User::whereKey($post->user_id)->increment('posts_count');

        $parent = null;

        if ($post->parent_id !== null) {
            $parent = Post::find($post->parent_id);

            $this->eachAncestor($post->parent_id, function (Post $ancestor): void {
                Post::whereKey($ancestor->id)->increment('replies_count');
                app(HotScore::class)->refresh($ancestor->id);
            });
        }

        if ($post->parent_id === null) {
            TimelineEntry::query()->insertOrIgnore([
                'actor_id' => $post->user_id,
                'post_id' => $post->id,
                'type' => TimelineEntryType::Post->value,
                'created_at' => now(),
            ]);
        }

        $excluded = [$post->user_id];
        $author = User::find($post->user_id);

        if ($parent !== null && $parent->user_id !== $post->user_id) {
            $excluded[] = $parent->user_id;
            $parent->author?->notify(new PostReplied($author, $post));
        }

        if ($post->quoted_post_id !== null) {
            Post::whereKey($post->quoted_post_id)->increment('quotes_count');
            app(HotScore::class)->refresh($post->quoted_post_id);

            $quoted = Post::find($post->quoted_post_id);

            if ($quoted !== null && $quoted->user_id !== $post->user_id) {
                $excluded[] = $quoted->user_id;
                $quoted->author?->notify(new PostQuoted($author, $post));
            }
        }

        if ($author !== null && str_contains($post->body, '@')) {
            NotifyMentions::dispatch($post->id, array_values(array_unique($excluded)));
        }
    }

    public function deleted(Post $post): void
    {
        User::whereKey($post->user_id)
            ->where('posts_count', '>', 0)
            ->decrement('posts_count');

        if ($post->parent_id !== null) {
            $amount = 1 + $this->activeDescendantCount($post);

            $this->eachAncestor($post->parent_id, function (Post $ancestor) use ($amount): void {
                Post::whereKey($ancestor->id)->update([
                    'replies_count' => max(0, (int) $ancestor->replies_count - $amount),
                ]);

                app(HotScore::class)->refresh($ancestor->id);
            });
        }

        if ($post->quoted_post_id !== null) {
            Post::whereKey($post->quoted_post_id)
                ->where('quotes_count', '>', 0)
                ->decrement('quotes_count');

            app(HotScore::class)->refresh($post->quoted_post_id);
        }

        TimelineEntry::query()->where('post_id', $post->id)->delete();

        $this->refreshTagCounts($post);
    }

    public function forceDeleting(Post $post): void
    {
        $media = app(MediaService::class);

        // Delete the stored files before the database rows are cascaded away.
        PostMedia::where('post_id', $post->id)->get()->each(function (PostMedia $item) use ($media): void {
            $media->deleteFiles($item);
        });

        $media->deleteCoverFiles($post->cover_path, $post->cover_thumb_path);
        $media->deleteInlineImages($post->body);
    }

    /**
     * Visit the given post and its ancestors until the root or a deleted post.
     *
     * @param  callable(Post): void  $callback
     */
    protected function eachAncestor(int $ancestorId, callable $callback): void
    {
        $visited = [];

        while ($ancestorId !== null && ! in_array($ancestorId, $visited, true)) {
            $visited[] = $ancestorId;

            $ancestor = Post::find($ancestorId);

            if ($ancestor === null) {
                return;
            }

            $callback($ancestor);
            $ancestorId = $ancestor->parent_id;
        }
    }

    /**
     * Count active replies below the given post at every nesting level.
     */
    protected function activeDescendantCount(Post $post): int
    {
        $count = 0;
        $frontier = [$post->id];

        while ($frontier !== []) {
            $children = Post::whereIn('parent_id', $frontier)->pluck('id')->all();

            $count += count($children);
            $frontier = $children;
        }

        return $count;
    }

    protected function refreshTagCounts(Post $post): void
    {
        $tagIds = $post->tags()->pluck('tags.id');

        foreach ($tagIds as $tagId) {
            $count = Post::whereHas(
                'tags',
                fn (Builder $query) => $query->where('tags.id', $tagId),
            )->count();

            Tag::whereKey($tagId)->update(['posts_count' => $count]);
        }
    }
}
