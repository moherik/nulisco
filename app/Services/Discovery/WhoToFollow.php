<?php

namespace App\Services\Discovery;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WhoToFollow
{
    /**
     * Suggested accounts the given viewer does not follow yet.
     *
     * @return Collection<int, User>
     */
    public function forUser(?User $viewer): Collection
    {
        $limit = (int) config('nulisco.discovery.suggestions_limit', 3);

        $query = User::query()
            ->whereNull('suspended_at')
            ->orderByDesc('followers_count')
            ->orderByDesc('posts_count')
            ->orderBy('id')
            ->limit($limit);

        if ($viewer !== null) {
            $followedIds = Follow::query()
                ->where('follower_id', $viewer->id)
                ->pluck('following_id')
                ->all();

            $query->whereKeyNot($viewer->id);

            if ($followedIds !== []) {
                $query->whereKeyNot($followedIds);
            }

            $query->withExists([
                'followers as viewer_follows' => fn (Builder $followQuery) => $followQuery
                    ->where('follower_id', $viewer->id),
            ]);
        }

        return $query->get();
    }
}
