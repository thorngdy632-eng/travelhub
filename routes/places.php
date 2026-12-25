<?php

use App\Http\Controllers\PlaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('places/geocode', [PlaceController::class, 'geocode'])->name('places.geocode');
    Route::resource('places', PlaceController::class);
    Route::post('places/{place}/favorite', [PlaceController::class, 'favorite'])->name('places.favorite');
});
