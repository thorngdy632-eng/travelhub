<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TravelHub Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kantumruy Pro', sans-serif; background: #f2f8f7; }
        .navbar { background: #0b4f8a; border-bottom: 4px solid #17936b; }
        .navbar .nav-link { color: rgba(255, 255, 255, .85); }
        .navbar .nav-link:hover, .navbar .nav-link.active { color: #fff; }
        .navbar .nav-link.active { font-weight: 600; }
        .navbar .language-switcher summary { color: rgba(255, 255, 255, .85); }
        .navbar .language-switcher summary:hover { color: #fff; }
        .language-switcher summary::-webkit-details-marker { display: none; }
        .btn-primary { --bs-btn-bg: #0b4f8a; --bs-btn-border-color: #0b4f8a; }
        .btn-outline-primary { --bs-btn-color: #0b4f8a; --bs-btn-border-color: #0b4f8a; --bs-btn-hover-bg: #0b4f8a; --bs-btn-hover-border-color: #0b4f8a; }
        .board { background: #fff; border-top: 4px solid #17936b; }
        .place-widgets-lang { display: flex; gap: 1rem; flex-wrap: wrap; }
        /* Khmer (km) only: keep combining marks together and give them room. */
        :lang(km), :lang(km) body, :lang(km) button, :lang(km) a, :lang(km) label,
        :lang(km) th, :lang(km) td, :lang(km) input, :lang(km) select, :lang(km) textarea { font-family: 'Kantumruy Pro', 'Noto Sans Khmer', sans-serif; }
        :lang(km), :lang(km) *, :lang(km) *::before, :lang(km) *::after { letter-spacing: normal !important; }
        :lang(km) button, :lang(km) [role='button'], :lang(km) input[type='submit'], :lang(km) input[type='button'], :lang(km) input[type='reset'], :lang(km) .btn { line-height: 1.7; }
        :lang(km) button.text-xs, :lang(km) a.text-xs, :lang(km) input.text-xs, :lang(km) .btn-sm { font-size: 0.875rem; line-height: 1.7; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}"><i class="bi bi-fuel-pump-fill me-2" aria-hidden="true"></i>TravelHub Cambodia</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#travelhubNav" aria-controls="travelhubNav" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="travelhubNav">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>{{ __('Dashboard') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('fuel.*') ? 'active' : '' }}" href="{{ route('fuel.index') }}"><i class="bi bi-fuel-pump me-1" aria-hidden="true"></i>{{ __('Fuel Prices') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('weather*') ? 'active' : '' }}" href="{{ route('weather') }}"><i class="bi bi-cloud-sun me-1" aria-hidden="true"></i>{{ __('Weather') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('currency*') ? 'active' : '' }}" href="{{ route('currency') }}"><i class="bi bi-currency-exchange me-1" aria-hidden="true"></i>{{ __('Currency') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('places.*') ? 'active' : '' }}" href="{{ route('places.index') }}"><i class="bi bi-map me-1" aria-hidden="true"></i>{{ __('Explore') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('chat.*') ? 'active' : '' }}" href="{{ route('chat.index') }}"><i class="bi bi-chat-dots me-1" aria-hidden="true"></i>{{ __('Chat') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('2fa.*') ? 'active' : '' }}" href="{{ route('2fa.show') }}"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>{{ __('Security') }}</a>
                </li>
                @can('viewAny', App\Models\User::class)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people me-1" aria-hidden="true"></i>{{ __('Users') }}</a>
                    </li>
                @endcan
            </ul>
            <ul class="navbar-nav align-items-xl-center">
                <li class="nav-item">
                    @include('partials.language')
                </li>
                <li class="nav-item ms-xl-2">
                    <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle me-1" aria-hidden="true"></i>{{ auth()->user()->name }}</a>
                </li>
                <li class="nav-item ms-xl-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>{{ __('Log Out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main class="container pb-5">
    @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent']))
        <div class="alert alert-success">{{ __(session('status')) }}</div>
    @endif
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
