<?php

use App\Http\Controllers\MyPostController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/p/{post}', [PostController::class, 'show'])->name('posts.show');

Route::middleware(['auth', 'not_suspended'])->group(function () {
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');

    Route::post('/posts', [PostController::class, 'store'])
        ->middleware('throttle:post-create')
        ->name('posts.store');

    Route::post('/posts/images', [PostController::class, 'storeImage'])
        ->middleware('throttle:post-create')
        ->name('posts.images.store');

    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::get('/my-posts', [MyPostController::class, 'index'])->name('my-posts.index');
    Route::get('/my-posts/{post}/history', [MyPostController::class, 'history'])->name('my-posts.history');
});
