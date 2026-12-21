<?php
namespace App\Http\Controllers;

class LanguageController extends Controller
{
    public function __invoke(string $locale)
    {
        abort_unless(in_array($locale, ['en', 'km', 'zh', 'fr'], true), 404);
        session(['locale' => $locale]);

        return back();
    }
}
