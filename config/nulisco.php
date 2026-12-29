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
        'max_media' => 4,
        'max_media_size_kb' => 5120,
        'feed_page_size' => 20,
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
