<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail() && config('travel.auto_verify_email')) {
            $request->user()->markEmailAsVerified();
        }

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        if ($request->user()->verificationMailFailed) {
            if (config('travel.auto_verify_on_mail_failure')) {
                $request->user()->markEmailVerifiedCleanly();

                return redirect()->intended(route('dashboard', absolute: false))
                    ->with('status', 'Email delivery is unavailable, so your account was verified automatically.');
            }

            return back()
                ->with('mail_failed', true)
                ->withErrors(['email' => __('We could not send the verification email. Please check mail settings or contact an administrator.')]);
        }

        return back()->with('status', 'verification-link-sent');
    }
}
