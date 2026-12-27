<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password', [
            'directReset' => (bool) config('travel.allow_direct_password_reset'),
        ]);
    }

    /**
     * Local/demo-only direct reset: email + new password, no email required.
     */
    public function directReset(Request $request): RedirectResponse
    {
        abort_unless((bool) config('travel.allow_direct_password_reset'), 404);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => __('We could not find a user with that email address.'),
            ]);
        }

        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        return redirect()->route('login')
            ->with('status', __('Password reset. You can log in with your new password.'));
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (app()->environment('production') && ! User::mailDeliveryConfigured()) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => __('Email delivery is not configured on this server. Contact an administrator or use the server console to reset your password.'),
            ]);
        }

        try {
            // We will send the password reset link to this user. Once we have attempted
            // to send the link, we will examine the response then see the message we
            // need to show to the user. Finally, we'll send out a proper response.
            $status = Password::sendResetLink(
                $request->only('email')
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput($request->only('email'))->withErrors([
                'email' => __('We could not send the password reset email. The mail server could not be reached; check mail settings or contact an administrator.'),
            ]);
        }

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
