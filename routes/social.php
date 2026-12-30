<?php

use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RepostController;
use Illuminate\Support\Facades\Route;

Route::get('/@{username}/followers', [ProfileController::class, 'followers'])
    ->where('username', '[A-Za-z0-9_]+')
    ->name('profile.followers');

Route::get('/@{username}/following', [ProfileController::class, 'following'])
    ->where('username', '[A-Za-z0-9_]+')
    ->name('profile.following');

Route::get('/@{username}', [ProfileController::class, 'show'])
    ->where('username', '[A-Za-z0-9_]+')
    ->name('profile.show');

Route::middleware(['auth', 'not_suspended', 'throttle:social-action'])->group(function () {
    Route::post('/posts/{post}/like', [LikeController::class, 'store'])->name('posts.like');
    Route::delete('/posts/{post}/like', [LikeController::class, 'destroy'])->name('posts.unlike');

    Route::post('/posts/{post}/bookmark', [BookmarkController::class, 'store'])->name('posts.bookmark');
    Route::delete('/posts/{post}/bookmark', [BookmarkController::class, 'destroy'])->name('posts.unbookmark');

    Route::post('/posts/{post}/repost', [RepostController::class, 'store'])->name('posts.repost');
    Route::delete('/posts/{post}/repost', [RepostController::class, 'destroy'])->name('posts.unrepost');

    Route::post('/follows/{user}', [FollowController::class, 'store'])->name('follows.store');
    Route::delete('/follows/{user}', [FollowController::class, 'destroy'])->name('follows.destroy');

    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::middleware(['auth', 'not_suspended', 'throttle:report'])->group(function () {
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
});
