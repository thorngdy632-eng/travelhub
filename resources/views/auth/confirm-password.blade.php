<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-shield-check" aria-hidden="true"></i>{{ __('Security') }}</span>
        <h1 class="th-form-title">{{ __('Confirm Password') }}</h1>
        <p class="th-form-sub">{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>
    </div>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="th-field">
            <label class="th-label" for="password">{{ __('Password') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input id="password" class="glass-input th-input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="current-password">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            <i class="bi bi-check2" aria-hidden="true"></i>{{ __('Confirm') }}
        </button>
    </form>
</x-guest-layout>
