<?php

namespace App\Enums;

enum NotificationType: string
{
    case Like = 'like';
    case Reply = 'reply';
    case Repost = 'repost';
    case Quote = 'quote';
    case Follow = 'follow';
    case Mention = 'mention';
    case PostApproved = 'post_approved';
    case PostRejected = 'post_rejected';
}
