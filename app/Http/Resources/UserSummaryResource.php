<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $viewer = $request->user();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'bio' => $user->bio,
            'avatar_url' => $user->avatar_url,
            'followers_count' => $user->followers_count,
            'posts_count' => $user->posts_count,
            'is_self' => $viewer !== null && $viewer->id === $user->id,
            'is_following' => (bool) ($user->viewer_follows ?? false),
        ];
    }
}
