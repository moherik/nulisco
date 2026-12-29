<?php

namespace App\Enums;

enum PostType: string
{
    case Post = 'post';
    case Article = 'article';

    public function maxChars(): int
    {
        return $this === self::Article
            ? (int) config('nulisco.posts.max_article_chars', 50000)
            : (int) config('nulisco.posts.max_chars', 500);
    }

    public function label(): string
    {
        return $this === self::Article ? 'Artikel' : 'Postingan';
    }
}
