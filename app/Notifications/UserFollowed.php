<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class UserFollowed extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Follow;
    }

    protected function message(): string
    {
        return $this->actorName.' mulai mengikuti Anda.';
    }

    protected function targetUrl(): string
    {
        return route('profile.show', ['username' => $this->actorUsername], false);
    }
}
