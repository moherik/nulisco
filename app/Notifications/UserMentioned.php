<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class UserMentioned extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Mention;
    }

    protected function message(): string
    {
        return $this->actorName.' menyebut Anda dalam sebuah postingan.';
    }
}
