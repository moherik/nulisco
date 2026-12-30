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
            Post::whereKey($post->parent_id)->increment('replies_count');
            $parent = Post::find($post->parent_id);
            app(HotScore::class)->refresh($post->parent_id);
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
            Post::whereKey($post->parent_id)
                ->where('replies_count', '>', 0)
                ->decrement('replies_count');

            app(HotScore::class)->refresh($post->parent_id);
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
