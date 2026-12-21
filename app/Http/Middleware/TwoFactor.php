<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Blocks every web page until a 2FA user has entered a code. */
class TwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user?->two_factor_confirmed_at
            && $request->session()->get('2fa_passed') !== $user->id
            && ! $request->routeIs('2fa.challenge', '2fa.verify', 'logout', 'language.switch')) {
            return $request->expectsJson() ? abort(403) : redirect()->route('2fa.challenge');
        }

        return $next($request);
    }
}
