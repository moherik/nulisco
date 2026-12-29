<?php

namespace App\Services\Feed;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ForYouFeedBuilder extends FeedBuilder
{
    /**
     * Top-level posts ranked by their time-decayed engagement score.
     *
     * @return Builder<Post>
     */
    public function query(?User $viewer): Builder
    {
        return $this->base($viewer)->hot();
    }
}
