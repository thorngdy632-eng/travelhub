<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public const SUPPORTED = ['en', 'km', 'zh', 'fr'];

    public function handle(Request $request, Closure $next)
    {
        $switched = false;

        if ($request->query->has('lang')) {
            $requested = $request->query('lang');
            if (is_string($requested) && in_array($requested, self::SUPPORTED, true)) {
                $request->session()->put('locale', $requested);
                $switched = true;
            }
            $this->forgetLangQuery($request);
        }

        $locale = $request->session()->get('locale', config('app.locale'));
        App::setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'en');

        $response = $next($request);

        if ($switched) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    /** Remove the one-time ?lang= parameter so controllers and paginators see the clean URL. */
    private function forgetLangQuery(Request $request): void
    {
        $request->query->remove('lang');
        $query = http_build_query($request->query->all());
        $request->server->set('QUERY_STRING', $query);

        $path = explode('?', (string) $request->server->get('REQUEST_URI', ''), 2)[0];
        $request->server->set('REQUEST_URI', ($path ?: $request->getPathInfo()).($query !== '' ? '?'.$query : ''));
    }
}
