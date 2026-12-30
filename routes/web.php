<?php

use App\Http\Controllers\FeedController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FeedController::class, 'index'])->name('home');
Route::get('/feed', [FeedController::class, 'index'])->name('feed');

require __DIR__.'/auth.php';
require __DIR__.'/posts.php';
require __DIR__.'/social.php';
require __DIR__.'/discovery.php';
require __DIR__.'/settings.php';
