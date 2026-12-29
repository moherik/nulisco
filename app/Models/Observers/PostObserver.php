<?php

namespace App\Models\Observers;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Tag;
use App\Models\User;
use App\Services\Posts\MediaService;
use Illuminate\Database\Eloquent\Builder;

class PostObserver
{
    public function created(Post $post): void
    {
        User::whereKey($post->user_id)->increment('posts_count');

        if ($post->parent_id !== null) {
            Post::whereKey($post->parent_id)->increment('replies_count');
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
        }

        $this->refreshTagCounts($post);
    }

    public function forceDeleting(Post $post): void
    {
        $media = app(MediaService::class);

        // Delete the stored files before the database rows are cascaded away.
        PostMedia::where('post_id', $post->id)->get()->each(function (PostMedia $item) use ($media): void {
            $media->deleteFiles($item);
        });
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
