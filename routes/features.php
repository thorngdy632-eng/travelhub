<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('notifications/summary', [NotificationController::class, 'summary'])->name('notifications.summary');
    Route::get('2fa', [TwoFactorController::class, 'show'])->middleware('verified')->name('2fa.show');
    Route::post('2fa', [TwoFactorController::class, 'enable'])->middleware(['verified', 'throttle:5,1'])->name('2fa.enable');
    Route::delete('2fa', [TwoFactorController::class, 'disable'])->middleware('throttle:5,1')->name('2fa.disable');
    Route::get('2fa/challenge', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('2fa/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('2fa.verify');
    Route::post('profile/photo', ProfilePhotoController::class)->name('profile.photo');

    Route::middleware('verified')->group(function () {
        Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('chat/users', [ChatController::class, 'users'])->name('chat.users');
        Route::get('chat/{user}/messages', [ChatController::class, 'messages'])->name('chat.messages');
        Route::get('chat/{user}', [ChatController::class, 'index'])->name('chat.show');
        Route::post('chat/{user}', [ChatController::class, 'store'])->middleware('throttle:60,1')->name('chat.store');
        Route::post('chat/{user}/read', [ChatController::class, 'read'])->name('chat.read');
        Route::patch('chat/messages/{message}', [ChatController::class, 'update'])->name('chat.messages.update');
        Route::delete('chat/messages/{message}', [ChatController::class, 'destroy'])->name('chat.messages.destroy');
        Route::post('chat/messages/{message}/forward', [ChatController::class, 'forward'])
            ->middleware('throttle:60,1')->name('chat.messages.forward');
    });
});
