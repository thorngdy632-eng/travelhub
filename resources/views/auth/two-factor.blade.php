<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Security') }}</span>
        <h1 class="th-form-title">{{ __('Two-factor authentication') }}</h1>
        @if ($mode === 'settings')
            <p class="th-form-sub">{{ __('Enable Two-Factor Authentication') }}</p>
        @endif
    </div>
    @if ($errors->any())
        <div class="th-alert th-alert-danger" role="alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif
    @if (session('codes'))
        <div class="th-recovery-box">
            <strong>{{ __('Save these recovery codes now. They are shown only once.') }}</strong>
            <div class="th-recovery-codes">
                @foreach (session('codes') as $c)
                    <code class="th-recovery-code">{{ $c }}</code>
                @endforeach
            </div>
        </div>
    @endif
    @if ($mode === 'settings' && $user->two_factor_confirmed_at)
        <div class="th-twofa-status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ __('2FA is on.') }}
        </div>
        <form method="POST" action="{{ route('2fa.disable') }}">
            @csrf @method('DELETE')
            <div class="th-field">
                <label class="th-label" for="twofa-password">{{ __('Current Password') }}</label>
                <input id="twofa-password" type="password" name="password" class="glass-input th-input" placeholder="{{ __('Current Password') }}" aria-label="{{ __('Current Password') }}" required>
            </div>
            <button type="submit" class="th-btn th-btn-danger-solid th-btn-block th-btn-lg">{{ __('Disable 2FA') }}</button>
        </form>
    @else
        @if ($mode === 'settings')
            <p class="th-form-sub mb-3">{{ __('Scan with Google Authenticator, then enter the 6-digit code.') }}</p>
            <div class="th-qr-box">{!! $qr !!}</div>
            <p class="th-help text-center">{{ __('Manual key:') }}</p>
            <div class="th-manual-key">{{ $secret }}</div>
        @else
            <p class="th-form-sub mb-3">{{ __('Enter your 6-digit code or a recovery code.') }}</p>
        @endif
        <form method="POST" action="{{ route($mode === 'settings' ? '2fa.enable' : '2fa.verify') }}">
            @csrf
            <div class="th-field">
                <label class="th-label" for="twofa-code">{{ __('Enter 6-digit OTP') }}</label>
                <input id="twofa-code" name="code" class="glass-input th-input th-otp-input" placeholder="{{ __('Enter 6-digit OTP') }}" autocomplete="one-time-code" aria-label="{{ __('Enter 6-digit OTP') }}" required autofocus>
            </div>
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">{{ $mode === 'settings' ? __('Enable 2FA') : __('Verify') }}</button>
        </form>
    @endif
    @if ($mode === 'settings')
        <p class="th-form-foot">
            <a class="th-link" href="{{ route('dashboard') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back to Dashboard') }}</a>
        </p>
    @endif
</x-guest-layout>
