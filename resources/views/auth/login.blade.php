<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>{{ __('Log in') }}</span>
        <h1 class="th-form-title">{{ __('Welcome Back') }}</h1>
        <p class="th-form-sub">{{ __('Login to your account') }}</p>
    </div>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}">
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
            <label class="th-label" for="password">{{ __('Password') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input id="password" class="glass-input th-input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="current-password">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="th-form-row">
            <label class="th-check">
                <input type="checkbox" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>
            @if (Route::has('password.request'))
                <a class="th-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
        </div>
        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            {{ __('Log in') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </button>
    </form>
    <p class="th-form-foot">{{ __("Don't have an account?") }} <a class="th-link" href="{{ route('register') }}">{{ __('Register') }}</a></p>
</x-guest-layout>
