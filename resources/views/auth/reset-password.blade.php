<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Security') }}</span>
        <h1 class="th-form-title">{{ __('Reset Password') }}</h1>
        <p class="th-form-sub">{{ __('Choose a new password for your account.') }}</p>
    </div>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="th-field">
            <label class="th-label" for="email">{{ __('Email') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <input id="email" class="glass-input th-input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="th-field">
            <label class="th-label" for="password">{{ __('Password') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input id="password" class="glass-input th-input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="th-field">
            <label class="th-label" for="password_confirmation">{{ __('Confirm Password') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <input id="password_confirmation" class="glass-input th-input" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            <i class="bi bi-check2" aria-hidden="true"></i>{{ __('Reset Password') }}
        </button>
    </form>
</x-guest-layout>
