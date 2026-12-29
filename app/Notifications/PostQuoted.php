<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class PostQuoted extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::Quote;
    }

    protected function message(): string
    {
        return $this->actorName.' mengutip postingan Anda.';
    }
}
