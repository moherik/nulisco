<?php

namespace App\Enums;

enum TimelineEntryType: string
{
    case Post = 'post';
    case Repost = 'repost';
}
