<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class PostApproved extends SocialNotification
{
    public function type(): NotificationType
    {
        return NotificationType::PostApproved;
    }

    protected function message(): string
    {
        if ($this->postTitle) {
            return 'Artikel "'.$this->postTitle.'" telah disetujui dan diterbitkan.';
        }

        return 'Artikel Anda telah disetujui dan diterbitkan.';
    }
}
