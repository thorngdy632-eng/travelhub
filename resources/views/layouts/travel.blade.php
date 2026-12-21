<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TravelHub Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kantumruy Pro', sans-serif; }
        /* Khmer (km) only: keep combining marks together and give them room. */
        :lang(km), :lang(km) body, :lang(km) button, :lang(km) a, :lang(km) label,
        :lang(km) th, :lang(km) td, :lang(km) input, :lang(km) select, :lang(km) textarea { font-family: 'Kantumruy Pro', 'Noto Sans Khmer', sans-serif; }
        :lang(km), :lang(km) *, :lang(km) *::before, :lang(km) *::after { letter-spacing: normal !important; }
        :lang(km) button, :lang(km) [role='button'], :lang(km) input[type='submit'], :lang(km) input[type='button'], :lang(km) input[type='reset'], :lang(km) .btn { line-height: 1.7; }
        :lang(km) button.text-xs, :lang(km) a.text-xs, :lang(km) input.text-xs, :lang(km) .btn-sm { font-size: 0.875rem; line-height: 1.7; }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark mb-3" style="background:#0b4f8a;border-bottom:4px solid #17936b">
    <div class="container flex-wrap justify-content-start gap-3">
        <a class="navbar-brand" href="{{ route('dashboard') }}">TravelHub Cambodia</a>
        <div class="text-white d-flex flex-wrap align-items-center gap-3">
            @include('partials.links')
            @include('partials.language')
            @auth
                <a href="{{ route('profile.edit') }}" style="color:inherit">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-light">{{ __('Log Out') }}</button>
                </form>
            @endauth
        </div>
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
