<?php

namespace App\Services\Feed;

use App\Enums\TimelineEntryType;
use App\Models\Follow;
use App\Models\Post;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class FollowingFeedBuilder
{
    /**
     * Timeline entries authored by the accounts the viewer follows.
     *
     * Each post appears at most once (the newest entry wins), and the
     * viewer's own entries are excluded.
     *
     * @return Builder<TimelineEntry>
     */
    public function entries(?User $viewer): Builder
    {
        if ($viewer === null) {
            return TimelineEntry::query()->whereRaw('1 = 0');
        }

        $followingIds = Follow::query()
            ->where('follower_id', $viewer->id)
            ->pluck('following_id')
            ->all();

        if ($followingIds === []) {
            return TimelineEntry::query()->whereRaw('1 = 0');
        }

        $types = [
            TimelineEntryType::Post->value,
            TimelineEntryType::Repost->value,
        ];

        $latestPerPost = TimelineEntry::query()
            ->selectRaw('MAX(id)')
            ->whereIn('actor_id', $followingIds)
            ->whereIn('type', $types)
            ->groupBy('post_id');

        return TimelineEntry::query()
            ->whereIn('id', $latestPerPost)
            ->whereHas('post', fn (Builder $query) => $query
                ->published()
                ->visibleTo($viewer)
                ->topLevel())
            ->with(['post' => function ($query) use ($viewer): void {
                $query->withViewerState($viewer)
                    ->with(['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags']);
            }])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
