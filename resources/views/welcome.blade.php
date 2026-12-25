@inject('dashboard', 'App\Services\DashboardService')
@php
    $d = $dashboard->data();
    $weather = $d['weather'];
    $fuel = $d['fuel'][0] ?? null;
    $exchange = $d['exchange'];
    $khrRate = $exchange['rates']['KHR'] ?? null;
    $spots = \App\Models\Place::where('type', 'attraction')->orderBy('name')->limit(4)->get();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TravelHub Cambodia</title>
    @include('partials.theme')
</head>
<body class="landing-body">
@include('partials.glass-orbs')
<header class="th-landing-header glass-nav">
    <div class="container">
        <nav class="th-landing-nav" aria-label="TravelHub Cambodia">
            @include('partials.logo')

            <div class="th-landing-links">
                <a href="{{ url('/') }}">{{ __('Home') }}</a>
                <a href="{{ route('places.index', ['type' => 'attraction']) }}">{{ __('Attractions') }}</a>
                <a href="{{ route('places.index', ['type' => 'hotel']) }}">{{ __('Hotels') }}</a>
                <a href="{{ route('fuel.index') }}">{{ __('Fuel') }}</a>
                <a href="{{ route('weather') }}">{{ __('Weather') }}</a>
            </div>

            <div class="th-landing-actions">
                @include('partials.language')
                @auth
                    <a class="glass-btn-primary th-btn th-btn-primary th-btn-sm" href="{{ route('dashboard') }}">
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i>{{ __('Dashboard') }}
                    </a>
                @else
                    <a class="th-btn th-btn-ghost th-btn-sm" href="{{ route('login') }}">{{ __('Log in') }}</a>
                    <a class="glass-btn-primary th-btn th-btn-primary th-btn-sm" href="{{ route('register') }}">{{ __('Register') }}</a>
                @endauth
            </div>
        </nav>
    </div>
</header>

<main>
    <section class="container th-landing-hero">
        <div>
            <span class="th-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i>TravelHub Cambodia</span>
            <h1 class="th-landing-title">{{ __('Discover') }} <span>{{ __('Cambodia') }}</span> {{ __('Together') }}</h1>
            <p class="th-landing-sub">{{ __('Your smart travel companion for a better journey') }}</p>
            <form class="th-landing-search glass-card" action="{{ route('places.index') }}" method="GET" role="search">
                <div class="th-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="th-input glass-input" type="search" name="q" placeholder="{{ __('Search destination') }}" aria-label="{{ __('Search destination') }}">
                </div>
                <button type="submit" class="glass-btn-primary th-btn th-btn-primary">
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>{{ __('Search') }}
                </button>
            </form>
        </div>
        <div class="th-landing-art">
            @include('partials.art')
        </div>
    </section>

    <section class="container">
        <div class="th-landing-stats">
            <div class="glass-card th-card th-landing-stat">
                <span><i class="bi bi-cloud-sun" aria-hidden="true"></i> {{ __('Weather') }} &middot; {{ config('travel.city') }}</span>
                <strong>{{ $weather ? $weather['temp'].'°C' : '—' }}</strong>
                <small>{{ $weather['description'] ?? __('Weather unavailable.') }}</small>
            </div>

            <div class="glass-card th-card th-landing-stat">
                <span><i class="bi bi-fuel-pump" aria-hidden="true"></i> {{ $fuel['label'] ?? __('Fuel') }} / L</span>
                <strong>{{ $fuel && $fuel['price'] !== null ? number_format($fuel['price']).' ៛' : '—' }}</strong>
                <small>
                    @if ($fuel && $fuel['change'] !== null && $fuel['change'] !== 0)
                        <span class="{{ $fuel['change'] > 0 ? 'text-danger' : 'text-success' }}">
                            <i class="bi {{ $fuel['change'] > 0 ? 'bi-arrow-up-short' : 'bi-arrow-down-short' }}" aria-hidden="true"></i>{{ number_format(abs($fuel['change'])) }}
                        </span>
                    @else
                        {{ __('No change') }}
                    @endif
                </small>
            </div>

            <div class="glass-card th-card th-landing-stat">
                <span><i class="bi bi-currency-exchange" aria-hidden="true"></i> USD / KHR</span>
                <strong>{{ $khrRate ? number_format($khrRate).' ៛' : '—' }}</strong>
                <small>{{ $khrRate ? __('1 USD equals').' '.number_format($khrRate).' KHR' : __('Rates unavailable.') }}</small>
            </div>
        </div>
    </section>

    <section class="container th-landing-section">
        <div class="th-section-head">
            <div>
                <h2 class="th-section-title">{{ __('Featured Attractions') }}</h2>
                <p class="th-section-sub">{{ __('Discover attractions, hotels and emergency contacts across Cambodia.') }}</p>
            </div>
            <a class="th-btn th-btn-outline th-btn-sm" href="{{ route('places.index', ['type' => 'attraction']) }}">
                {{ __('Explore') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        <div class="th-spots-grid">
            @forelse ($spots as $spot)
                <a class="th-spot-card glass-card" href="{{ route('places.index', ['q' => $spot->name]) }}">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <strong>{{ $spot->name }}</strong>
                    <small>{{ $spot->province }}</small>
                </a>
            @empty
                <div class="glass-card th-card th-spot-card">
                    <i class="bi bi-compass" aria-hidden="true"></i>
                    <strong>{{ __('Featured Attractions') }}</strong>
                    <small>{{ __('Attractions will appear here once an admin adds them.') }}</small>
                </div>
            @endforelse
        </div>
    </section>
</main>

<footer class="container py-4 text-center">
    <img src="{{ asset('logo.png') }}" alt="Traveling Cambodia" class="th-footer-logo" width="1200" height="400">
</footer>
</body>
</html>
