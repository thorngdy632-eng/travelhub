<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-key" aria-hidden="true"></i>{{ __('Reset Password') }}</span>
        <h1 class="th-form-title">{{ __('Forgot Password?') }}</h1>
        <p class="th-form-sub">{{ __("No worries! We'll help you reset it.") }}</p>
    </div>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($directReset)
        <div class="th-alert th-alert-success" role="status">
            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
            <span>{{ __('Local direct reset is enabled. Enter your email and new password — no email is required.') }}</span>
        </div>
        <form method="POST" action="{{ route('password.direct-reset') }}">
            @csrf
            <div class="th-field">
                <label class="th-label" for="email">{{ __('Email') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <input id="email" class="glass-input th-input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div class="th-field">
                <label class="th-label" for="password">{{ __('New Password') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input id="password" class="glass-input th-input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password">
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div class="th-field">
                <label class="th-label" for="password_confirmation">{{ __('Confirm Password') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <input id="password_confirmation" class="glass-input th-input" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
                <i class="bi bi-shield-check" aria-hidden="true"></i>{{ __('Reset Password') }}
            </button>
        </form>
    @else
        @if (app()->environment('production') && ! \App\Models\User::mailDeliveryConfigured())
            <div class="th-alert th-alert-danger" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span>{{ __('Email delivery is not configured on this server. Contact an administrator or use the server console to reset your password.') }}</span>
            </div>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="th-field">
                <label class="th-label" for="email">{{ __('Email') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <input id="email" class="glass-input th-input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
                <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i>{{ __('Email Password Reset Link') }}
            </button>
        </form>
    @endif

    <p class="th-form-foot">
        <a class="th-link" href="{{ route('login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back to Login') }}</a>
    </p>
</x-guest-layout>
