<?php

namespace App\Services\Social;

use App\Models\Follow;
use App\Models\User;
use App\Notifications\UserFollowed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FollowService
{
    /**
     * @return array{active: bool, followers_count: int}
     */
    public function follow(User $follower, User $target): array
    {
        if ($follower->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat mengikuti diri sendiri.',
            ]);
        }

        $created = DB::transaction(function () use ($follower, $target): bool {
            $inserted = Follow::query()->insertOrIgnore([
                'follower_id' => $follower->id,
                'following_id' => $target->id,
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                User::whereKey($follower->id)->increment('following_count');
                User::whereKey($target->id)->increment('followers_count');
            }

            return $inserted > 0;
        });

        if ($created) {
            $target->notify(new UserFollowed($follower));
        }

        return [
            'active' => true,
            'followers_count' => (int) User::whereKey($target->id)->value('followers_count'),
        ];
    }

    /**
     * @return array{active: bool, followers_count: int}
     */
    public function unfollow(User $follower, User $target): array
    {
        DB::transaction(function () use ($follower, $target): void {
            $deleted = Follow::query()
                ->where('follower_id', $follower->id)
                ->where('following_id', $target->id)
                ->delete();

            if ($deleted > 0) {
                User::whereKey($follower->id)
                    ->where('following_count', '>', 0)
                    ->decrement('following_count');

                User::whereKey($target->id)
                    ->where('followers_count', '>', 0)
                    ->decrement('followers_count');
            }
        });

        return [
            'active' => false,
            'followers_count' => (int) User::whereKey($target->id)->value('followers_count'),
        ];
    }
}
