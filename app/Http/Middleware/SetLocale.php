<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', config('app.locale'));
        App::setLocale(in_array($locale, ['en', 'km', 'zh', 'fr'], true) ? $locale : 'en');

        return $next($request);
    }
}
