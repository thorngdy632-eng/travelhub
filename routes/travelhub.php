<?php
use App\Http\Controllers\FuelPriceController;
use App\Http\Controllers\TravelInfoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('weather', [TravelInfoController::class, 'weather'])->middleware('throttle:30,1')->name('weather');
    Route::get('currency', [TravelInfoController::class, 'currency'])->name('currency');
    Route::resource('fuel', FuelPriceController::class)->except('show');
});
