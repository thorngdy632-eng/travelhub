<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-envelope-check" aria-hidden="true"></i>{{ __('Email') }}</span>
        <h1 class="th-form-title">{{ __('Verify Your Email') }}</h1>
        <p class="th-form-sub">{{ __("We've sent a verification link to") }} <strong>{{ auth()->user()->email }}</strong></p>
    </div>
    @if (session('status') == 'verification-link-sent')
        <div class="th-alert th-alert-success" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</span>
        </div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            <i class="bi bi-send" aria-hidden="true"></i>{{ __('Resend Verification Email') }}
        </button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">
        @csrf
        <button type="submit" class="th-link border-0 bg-transparent p-0"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>
