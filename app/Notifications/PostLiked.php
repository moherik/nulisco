<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class PostLiked extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Like;
    }

    protected function message(): string
    {
        return $this->actorName.' menyukai postingan Anda.';
    }
}
