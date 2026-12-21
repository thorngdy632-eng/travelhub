@extends('layouts.travelhub')

@section('content')
<h1 class="h3 mb-4"><i class="bi bi-person-circle me-2 text-primary" aria-hidden="true"></i>{{ __('Profile') }}</h1>

<div class="mx-auto" style="max-width: 48rem">
    <div class="board p-4 mb-4">
        @include('partials.photo')
    </div>

    <div class="board p-4 mb-4">
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="board p-4 mb-4">
        @include('profile.partials.update-password-form')
    </div>

    <div class="board p-4">
        @include('profile.partials.delete-user-form')
    </div>
</div>
@endsection
