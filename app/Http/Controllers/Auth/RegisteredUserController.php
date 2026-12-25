<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', Rule::in(User::REGISTERABLE_ROLES)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? User::ROLE_TRAVELER,
        ]);

        $autoVerifyByConfig = (bool) config('travel.auto_verify_email');
        $autoVerifyByMail = (bool) config('travel.auto_verify_on_mail_failure')
            && ! User::mailDeliveryConfigured();

        if ($autoVerifyByConfig || $autoVerifyByMail) {
            $user->markEmailAsVerified();
        }

        event(new Registered($user));

        Auth::login($user);

        $fallbackVerified = false;

        if (! $user->hasVerifiedEmail() && $user->verificationMailFailed && config('travel.auto_verify_on_mail_failure')) {
            $user->markEmailVerifiedCleanly();
            $fallbackVerified = true;
        }

        if ($fallbackVerified || (! $autoVerifyByConfig && $autoVerifyByMail)) {
            return redirect(route('dashboard', absolute: false))
                ->with('status', 'Email delivery is unavailable, so your account was verified automatically.');
        }

        return redirect(route('dashboard', absolute: false));
    }
}
