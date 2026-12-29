<?php

use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/search', [SearchController::class, 'index'])->name('search.index');

Route::get('/tags/{slug}', [TagController::class, 'show'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('tags.show');
