<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-envelope-check" aria-hidden="true"></i>{{ __('Email') }}</span>
        <h1 class="th-form-title">{{ __('Verify Your Email') }}</h1>
        <p class="th-form-sub">{{ __("We've sent a verification link and 6-digit code to") }} <strong>{{ auth()->user()->email }}</strong></p>
    </div>
    @if (session('status') == 'verification-link-sent')
        <div class="th-alert th-alert-success" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</span>
        </div>
    @endif
    @if (session('mail_failed') || $errors->has('email'))
        <div class="th-alert th-alert-danger" role="alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span>{{ $errors->first('email') ?: __('We could not send the verification email. Please check mail settings or contact an administrator.') }}</span>
        </div>
    @endif
    <form method="POST" action="{{ route('verification.code') }}" class="mb-4">
        @csrf
        <div class="th-field">
            <label class="th-label" for="verification-code">{{ __('Verification code') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <input id="verification-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" value="{{ old('code') }}" class="glass-input th-input @error('code') is-invalid @enderror" placeholder="123456" required autocomplete="one-time-code">
            </div>
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            <i class="bi bi-shield-check" aria-hidden="true"></i>{{ __('Verify Email') }}
        </button>
        <p class="th-help mt-2 text-center">{{ __('Enter the 6-digit code from your email. The link in the email also works.') }}</p>
    </form>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="th-btn th-btn-outline th-btn-lg th-btn-block">
            <i class="bi bi-send" aria-hidden="true"></i>{{ __('Resend Verification Email') }}
        </button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">
        @csrf
        <button type="submit" class="th-link border-0 bg-transparent p-0"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>
