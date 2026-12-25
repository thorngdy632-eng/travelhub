<?php

namespace App\Http\Controllers;

use App\Http\Requests\TwoFactorCodeRequest;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function show(Request $request, Google2FA $google)
    {
        $user = $request->user();
        $secret = $qr = null;
        if (! $user->two_factor_confirmed_at) {
            if (! $user->two_factor_secret) {
                $user->forceFill(['two_factor_secret' => encrypt($google->generateSecretKey())])->save();
            }
            $secret = decrypt($user->two_factor_secret);
            $qr = (new Writer(new ImageRenderer(new RendererStyle(220, 0), new SvgImageBackEnd)))
                ->writeString($google->getQRCodeUrl(config('app.name'), $user->email, $secret));
        }

        return view('auth.two-factor', ['mode' => 'settings', 'user' => $user, 'secret' => $secret, 'qr' => $qr]);
    }

    public function enable(TwoFactorCodeRequest $request, Google2FA $google)
    {
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at || ! $user->two_factor_secret, 403);
        $this->checkOtp($user, $request->code, $google);
        $codes = collect(range(1, 8))->map(fn () => Str::random(10));
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt($codes->map(fn ($c) => hash('sha256', $c))->all()),
        ])->save();
        session(['2fa_passed' => $user->id]);

        return to_route('2fa.show')->with('codes', $codes->all());
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $request->session()->forget('2fa_passed');

        return to_route('2fa.show');
    }

    public function challenge()
    {
        return view('auth.two-factor', ['mode' => 'challenge']);
    }

    public function verify(TwoFactorCodeRequest $request, Google2FA $google)
    {
        $user = $request->user();
        abort_unless($user->two_factor_confirmed_at, 403);
        $codes = decrypt($user->two_factor_recovery_codes);
        $used = array_search(hash('sha256', $request->code), $codes, true);
        if ($used !== false) { // each recovery code works once
            unset($codes[$used]);
            $user->forceFill(['two_factor_recovery_codes' => encrypt($codes)])->save();
        } else {
            $this->checkOtp($user, $request->code, $google);
        }
        $request->session()->regenerate();
        session(['2fa_passed' => $user->id]);

        return redirect()->intended(route('dashboard'));
    }

    /** Accepts a code only once, to stop replay. */
    private function checkOtp($user, string $code, Google2FA $google): void
    {
        $key = "otp:{$user->id}";
        $time = $google->verifyKeyNewer(decrypt($user->two_factor_secret), $code, Cache::get($key, 0));
        if ($time === false) {
            throw ValidationException::withMessages(['code' => __('That code is not valid.')]);
        }
        Cache::put($key, $time, 120);
    }
}
