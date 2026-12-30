<?php

use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/search', [SearchController::class, 'index'])->name('search.index');

Route::get('/suggest/tags', [SuggestionController::class, 'tags'])
    ->middleware('throttle:60,1')
    ->name('suggest.tags');

Route::get('/suggest/users', [SuggestionController::class, 'users'])
    ->middleware('throttle:60,1')
    ->name('suggest.users');

Route::get('/tags/{slug}', [TagController::class, 'show'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('tags.show');
