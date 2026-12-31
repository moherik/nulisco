<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Post;
use App\Models\User;

class PostRejected extends SocialNotification
{
    public function __construct(
        User $actor,
        ?Post $post = null,
        public string $reason = '',
    ) {
        parent::__construct($actor, $post);
    }

    public function type(): NotificationType
    {
        return NotificationType::PostRejected;
    }

    protected function message(): string
    {
        if ($this->postTitle) {
            return 'Artikel "'.$this->postTitle.'" ditolak oleh moderator.';
        }

        return 'Artikel Anda ditolak oleh moderator.';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            ...parent::toArray($notifiable),
            'moderation_note' => $this->reason,
        ];
    }
}
