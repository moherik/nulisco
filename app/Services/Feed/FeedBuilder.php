<?php

namespace App\Services\Feed;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

abstract class FeedBuilder
{
    /**
     * Base query shared by the feed builders.
     *
     * @return Builder<Post>
     */
    protected function base(?User $viewer): Builder
    {
        return Post::query()
            ->published()
            ->visibleTo($viewer)
            ->topLevel()
            ->with(['author', 'media', 'quotedPost.author', 'quotedPost.media', 'tags'])
            ->withViewerState($viewer);
    }
}
