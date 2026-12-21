<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TravelHub Cambodia</title>
    @vite(['resources/js/app.js'])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Kantumruy Pro',sans-serif}</style>
</head>
<body class="bg-light">
<nav class="navbar px-3 mb-3" style="background:#0b4f8a">
    <div class="container-fluid flex-wrap gap-2 px-0">
        <a class="navbar-brand text-white" href="{{ route('dashboard') }}">TravelHub Cambodia</a>
        <div class="text-white d-flex flex-wrap align-items-center gap-3">
            @include('partials.links')
            @include('partials.language')
            @auth
                <a href="{{ route('profile.edit') }}" class="text-white text-decoration-none">{{ auth()->user()->name }}</a>
            @endauth
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-sm btn-light">{{ __('Log Out') }}</button>
        </form>
    </div>
</nav>
<main class="container pb-4">
    @if (session('status')) <div class="alert alert-success">{{ __(session('status')) }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
