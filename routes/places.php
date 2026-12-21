<?php
use App\Http\Controllers\{AdminUserController, PlaceController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('places', PlaceController::class)->except('show');
    Route::post('places/{place}/favorite', [PlaceController::class, 'favorite'])->name('places.favorite');
    Route::resource('admin/users', AdminUserController::class)->only(['index', 'update', 'destroy'])->names('admin.users');
});
