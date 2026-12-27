@extends('layouts.travel')
@section('content')
<div class="mx-auto" style="max-width: 36rem">
    <div class="th-page-head">
        <div>
            <span class="th-eyebrow"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}</span>
            <h1 class="th-page-title">{{ __('Reset Password') }}</h1>
            <p class="th-page-sub">{{ __('Set a new password for :name.', ['name' => $user->name]) }}</p>
        </div>
        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.users.index') }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back') }}
        </a>
    </div>

    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="glass-card th-card th-card-pad">
        @csrf
        <div class="th-field">
            <label class="th-label" for="admin-reset-email">{{ __('Email') }}</label>
            <input id="admin-reset-email" type="email" value="{{ $user->email }}" class="glass-input th-input" disabled>
        </div>

        <div class="th-field">
            <label class="th-label" for="admin-reset-password">{{ __('New Password') }}</label>
            <input id="admin-reset-password" name="password" type="password" class="glass-input th-input @error('password') is-invalid @enderror" placeholder="{{ __('New Password') }}" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="th-field">
            <label class="th-label" for="admin-reset-password-confirmation">{{ __('Confirm Password') }}</label>
            <input id="admin-reset-password-confirmation" name="password_confirmation" type="password" class="glass-input th-input" placeholder="{{ __('Confirm Password') }}" required autocomplete="new-password">
        </div>

        <p class="th-help">{{ __('Set a new password for this user. They can log in with it immediately.') }}</p>

        <div class="th-btn-group">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary">
                <i class="bi bi-check2" aria-hidden="true"></i>{{ __('Reset Password') }}
            </button>
            <a class="th-btn th-btn-outline" href="{{ route('admin.users.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
@endsection
