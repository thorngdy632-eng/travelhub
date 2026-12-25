@extends('layouts.travelhub')

@section('content')
<div class="th-profile-wrap" id="account-settings">
    <div class="th-page-head mb-0">
        <div>
            <span class="th-eyebrow"><i class="bi bi-person-circle" aria-hidden="true"></i>{{ __('Account') }}</span>
            <h1 class="th-page-title">{{ __('Profile') }}</h1>
            <p class="th-page-sub">{{ __('Manage your account') }}</p>
        </div>
    </div>

    <div class="glass-card th-card th-profile-card">
        @include('partials.photo')
    </div>

    <div class="glass-card th-card th-profile-card" id="profile-information">
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="glass-card th-card th-profile-card" id="update-password">
        @include('profile.partials.update-password-form')
    </div>

    <div class="glass-card th-card th-profile-card th-danger-zone" id="delete-account">
        @include('profile.partials.delete-user-form')
    </div>
</div>
@endsection
