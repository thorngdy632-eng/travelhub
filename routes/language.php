<?php
use App\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Route;

Route::get('language/{locale}', LanguageController::class)->name('language.switch');
