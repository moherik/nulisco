<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class PostReplied extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Reply;
    }

    protected function message(): string
    {
        return $this->actorName.' membalas postingan Anda.';
    }
}
