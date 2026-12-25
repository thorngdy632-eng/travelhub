<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserLocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/user/location', [UserLocationController::class, 'update'])
        ->middleware('throttle:60,1')
        ->name('user.location.update');
});

require __DIR__.'/auth.php';
require __DIR__.'/travelhub.php';
require __DIR__.'/language.php';

require __DIR__.'/features.php';
require __DIR__.'/places.php';
require __DIR__.'/admin.php';
