@extends('layouts.bs')
@section('content')
<div class="card card-body mx-auto text-center" style="max-width:28rem">
    <h1 class="h4">{{ __('Two-factor authentication') }}</h1>
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @if (session('codes'))
        <div class="alert alert-warning">{{ __('Save these recovery codes now. They are shown only once.') }}<br>
            @foreach (session('codes') as $c) <code class="d-block">{{ $c }}</code> @endforeach
        </div>
    @endif
    @if ($mode === 'settings' && $user->two_factor_confirmed_at)
        <p class="text-success">{{ __('2FA is on.') }}</p>
        <form method="POST" action="{{ route('2fa.disable') }}">
            @csrf
            @method('DELETE')
            <input type="password" name="password" class="form-control mb-2" placeholder="{{ __('Current Password') }}" aria-label="{{ __('Current Password') }}" required>
            <button class="btn btn-danger">{{ __('Disable 2FA') }}</button>
        </form>
    @else
        @if ($mode === 'settings')
            <p>{{ __('Scan with Google Authenticator, then enter the 6-digit code.') }}</p>
            <div class="mb-2">{!! $qr !!}</div>
            <p class="small">{{ __('Manual key:') }} <code>{{ $secret }}</code></p>
        @else
            <p>{{ __('Enter your 6-digit code or a recovery code.') }}</p>
        @endif
        <form method="POST" action="{{ route($mode === 'settings' ? '2fa.enable' : '2fa.verify') }}">
            @csrf
            <input name="code" class="form-control text-center mb-2" autocomplete="one-time-code" aria-label="{{ $mode === 'settings' ? __('Enable 2FA') : __('Verify') }}" required autofocus>
            <button class="btn btn-primary">{{ $mode === 'settings' ? __('Enable 2FA') : __('Verify') }}</button>
        </form>
    @endif
</div>
@endsection
