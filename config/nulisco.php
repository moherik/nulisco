<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Posting Limits
    |--------------------------------------------------------------------------
    */

    'posts' => [
        'max_chars' => 500,
        'max_article_chars' => 50000,
        'max_title_chars' => 150,
        'excerpt_chars' => 180,
        'max_tags' => 5,
        'max_media' => 4,
        'max_media_size_kb' => 5120,
        'feed_page_size' => 20,
        'media_disk' => env('NULISCO_MEDIA_DISK', 'public'),
        'thumb_width' => 720,
    ],

    /*
    |--------------------------------------------------------------------------
    | Feed Ranking
    |--------------------------------------------------------------------------
    |
    | The "For You" feed ranks posts by a time-decayed engagement score:
    | engagement / (age_in_hours + base_hours) ^ gravity.
    |
    */

    'feed' => [
        'weights' => [
            'like' => 3,
            'reply' => 4,
            'repost' => 5,
            'quote' => 3,
            'bookmark' => 2,
        ],
        'gravity' => 1.5,
        'base_hours' => 2,
        'hot_window_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    'search' => [
        'min_chars' => 2,
        'max_chars' => 100,
        'limit' => 20,
        'suggestions_limit' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Discovery
    |--------------------------------------------------------------------------
    */

    'discovery' => [
        'trends_limit' => 5,
        'trends_window_days' => 7,
        'suggestions_limit' => 3,
        'cache_ttl' => [
            'trends' => 600,
            'suggestions' => 600,
            'categories' => 3600,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Maintenance
    |--------------------------------------------------------------------------
    */

    'media' => [
        'cleanup_min_age_minutes' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Profile Settings
    |--------------------------------------------------------------------------
    */

    'profile' => [
        'bio_max_chars' => 300,
        'website_max_chars' => 255,
        'avatar_max_kb' => 2048,
        'avatar_size' => 400,
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Reports
    |--------------------------------------------------------------------------
    */

    'reports' => [
        'details_max_chars' => 500,
        'rate_limit_per_minute' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | SEO
    |--------------------------------------------------------------------------
    |
    | Default metadata used by App\Support\Seo. The og:locale reflects the
    | Indonesian UI regardless of the application locale.
    |
    */

    'seo' => [
        'site_name' => env('APP_NAME', 'Nulisco'),
        'description' => 'Nulisco adalah platform social blogging untuk menulis cerita pendek dan artikel, lalu berdiskusi lewat balasan, kutipan, dan repost.',
        'image' => env('NULISCO_SEO_IMAGE'),
        'locale' => 'id_ID',
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved Usernames
    |--------------------------------------------------------------------------
    |
    | Usernames that cannot be registered because they collide with routes
    | or system-level names.
    |
    */

    'reserved_usernames' => [
        'admin',
        'administrator',
        'api',
        'auth',
        'bookmarks',
        'explore',
        'feed',
        'help',
        'home',
        'login',
        'logout',
        'notifications',
        'p',
        'register',
        'search',
        'settings',
        'signin',
        'signup',
        'support',
        'tags',
        'verify-email',
    ],

];
