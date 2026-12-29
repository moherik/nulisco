<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class PostReposted extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Repost;
    }

    protected function message(): string
    {
        return $this->actorName.' membagikan ulang postingan Anda.';
    }
}
