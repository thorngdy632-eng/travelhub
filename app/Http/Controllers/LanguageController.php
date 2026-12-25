<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;

class LanguageController extends Controller
{
    public function __invoke(string $locale)
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
        session(['locale' => $locale]);

        return back();
    }
}
