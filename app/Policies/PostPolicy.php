<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Anyone may browse the composer, but suspended users may not publish.
     */
    public function create(User $user): bool
    {
        return ! $user->isSuspended();
    }

    public function view(?User $user, Post $post): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        if ($post->author?->isSuspended()) {
            return false;
        }

        if ($post->status !== PostStatus::Published) {
            return $user !== null && $post->user_id === $user->id;
        }

        if ($post->visibility === PostVisibility::Public) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($post->user_id === $user->id) {
            return true;
        }

        return $post->visibility === PostVisibility::Followers
            && $user->follows($post->user_id);
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $user->isAdmin() || $post->user_id === $user->id;
    }

    /**
     * Only published content accepts likes, bookmarks, reposts, reports, replies, and quotes.
     */
    public function interact(?User $user, Post $post): bool
    {
        if ($post->trashed()) {
            return false;
        }

        if ($post->author?->isSuspended()) {
            return false;
        }

        return $post->status === PostStatus::Published;
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $user->isAdmin() || $post->user_id === $user->id;
    }
}
