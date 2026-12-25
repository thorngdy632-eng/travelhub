<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'TravelHub Cambodia') }}</title>
    @include('partials.theme')
</head>
<body class="guest-body">
@include('partials.glass-orbs')
<div class="guest-shell">
    <aside class="guest-aside">
        <svg class="guest-aside-waves" viewBox="0 0 800 1000" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
            <path d="M-60 300 C 150 190 330 300 550 180 C 690 102 790 40 900 -20 L 900 60 C 780 130 680 200 560 272 C 340 392 160 282 -60 392 Z" fill="rgba(255,255,255,0.05)"/>
            <path d="M-80 830 C 140 700 320 820 540 680 C 690 584 790 510 920 446 L 920 520 C 790 584 690 658 550 754 C 330 894 150 774 -80 904 Z" fill="rgba(255,255,255,0.05)"/>
            <g>
                <path class="wave-line" d="M-70 700 C 140 570 300 690 510 560 C 660 464 760 390 880 330"/>
                <path class="wave-line is-soft" d="M-90 752 C 140 614 310 736 530 602 C 680 506 780 434 900 372"/>
                <path class="wave-line" d="M-80 810 C 150 668 320 790 550 650 C 700 554 800 480 930 416"/>
                <path class="wave-line is-soft" d="M-110 868 C 150 720 340 842 574 698 C 722 604 830 532 950 464"/>
                <path class="wave-line is-soft" d="M-120 936 C 170 782 360 906 610 752 C 760 660 850 600 970 536"/>
                <path class="wave-line" d="M-110 392 C 130 286 310 398 540 278 C 690 198 800 140 950 96"/>
                <path class="wave-line is-soft" d="M-100 470 C 120 360 300 470 520 350 C 670 268 790 196 930 140"/>
            </g>
        </svg>
        <div class="guest-aside-top">
            @include('partials.logo')
            @include('partials.language')
        </div>
        <div class="guest-aside-content">
            <span class="guest-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i>{{ __('Travel smarter across Cambodia') }}</span>
            <h2 class="guest-aside-title">{{ __('Everything you need for the journey.') }}</h2>
            <p class="guest-aside-text">{{ __('Fuel prices, weather, exchange rates and local places in one place.') }}</p>
            <div class="guest-features">
                <div class="guest-feature"><i class="bi bi-fuel-pump" aria-hidden="true"></i><span>{{ __('Fuel prices') }}</span></div>
                <div class="guest-feature"><i class="bi bi-cloud-sun" aria-hidden="true"></i><span>{{ __('Weather') }}</span></div>
                <div class="guest-feature"><i class="bi bi-currency-exchange" aria-hidden="true"></i><span>{{ __('Currency') }}</span></div>
                <div class="guest-feature"><i class="bi bi-compass" aria-hidden="true"></i><span>{{ __('Explore') }}</span></div>
            </div>
        </div>
    </aside>
    <div class="guest-main">
        <div class="guest-orbs" aria-hidden="true">
            <span class="guest-orb guest-orb-1"></span>
            <span class="guest-orb guest-orb-2"></span>
            <span class="guest-orb guest-orb-3"></span>
        </div>
        <div class="guest-mobile-bar">
            @include('partials.logo')
            @include('partials.language')
        </div>
        <section class="guest-card glass-card {{ request()->routeIs('2fa.*') ? 'guest-card-wide' : '' }}">
            {{ $slot }}
        </section>
        <div class="th-guest-footer">
            <img src="{{ asset('logo.png') }}" alt="Traveling Cambodia" class="th-footer-logo" width="1200" height="400">
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
