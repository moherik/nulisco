<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'not_suspended'])->group(function () {
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('settings.profile.edit');
    Route::patch('/settings/profile', [ProfileController::class, 'update'])->name('settings.profile.update');

    Route::get('/settings/account', [AccountController::class, 'edit'])->name('settings.account.edit');
    Route::patch('/settings/account/email', [AccountController::class, 'updateEmail'])->name('settings.email.update');
    Route::patch('/settings/account/password', [AccountController::class, 'updatePassword'])->name('settings.password.update');
    Route::delete('/settings/account', [AccountController::class, 'destroy'])->name('settings.account.destroy');
});
