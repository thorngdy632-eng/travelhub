@extends('layouts.travelhub')
@inject('dashboard', 'App\Services\DashboardService')

@section('content')
@php
    $user = auth()->user();
    $d = $dashboard->data();
    $weather = $d['weather'];
    $exchange = $d['exchange'];
    $fuel = $d['fuel'][0] ?? null;
    $khrRate = $exchange['rates']['KHR'] ?? null;
    $unreadMessages = \App\Models\Message::where('receiver_id', $user->id)->where('is_read', false)->count();
@endphp

<div class="th-hero-panel" style="--th-hero-bg: url('{{ asset('images/angkor-wat-dashboard-bg.png') }}');">
    <div class="th-hero-copy">
        <span class="th-eyebrow th-hero-eyebrow">
            <svg class="th-hero-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>
                <path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>
            </svg>
            {{ __('Overview') }}
        </span>
        <h1 class="th-hero-title">{{ __('Welcome, :name', ['name' => $user->name]) }}</h1>
        <p class="th-hero-sub">{{ __('Your travel command center for Cambodia.') }}</p>
        <div class="th-hero-actions">
            <a class="th-btn th-btn-light" href="{{ route('places.index') }}">
                <svg class="th-hero-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="10"/>
                    <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                </svg>{{ __('Explore') }}
            </a>
            @can('create', \App\Models\Place::class)
                <a class="th-btn th-btn-ghost-light" href="{{ route('places.create') }}">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Share a place') }}
                </a>
            @endcan
            @can('create', App\Models\FuelPrice::class)
                <a class="th-btn th-btn-ghost-light" href="{{ route('fuel.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('Add fuel price') }}
                </a>
            @endcan
            @if ($user->isAdmin())
                <a class="th-btn th-btn-ghost-light" href="{{ route('admin.dashboard') }}">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}
                </a>
            @endif
        </div>
    </div>
    <div class="th-hero-side">
        <div class="th-hero-profile">
            @if ($user->avatar)
                <img class="th-avatar" src="{{ asset('storage/'.$user->avatar) }}" alt="{{ __('Profile photo') }}">
            @else
                <span class="th-avatar th-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <div class="th-hero-profile-body">
                <strong>{{ $user->name }}</strong>
                <small>{{ $user->email }}</small>
                <span class="glass-pill th-badge">{{ $user->roleLabel() }}</span>
            </div>
        </div>
    </div>
</div>

<div class="th-stats-grid">
    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon blue" aria-hidden="true"><i class="bi bi-cloud-sun"></i></span>
            <span class="glass-pill th-badge th-badge-neutral">{{ config('travel.city') }}</span>
        </div>
        <span class="th-stat-label">{{ __('Weather') }}</span>
        <span class="th-stat-value">{{ $weather ? $weather['temp'].'°C' : '—' }}</span>
        <span class="th-stat-meta">{{ $weather ? __($weather['description']) : __('Weather unavailable.') }}</span>
        @if ($weather && ! empty($weather['provider']))
            <span class="th-stat-credit">{{ __('Weather data provided by') }} <a href="{{ $weather['provider_url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $weather['provider'] }}</a></span>
        @endif
        <div class="th-stat-foot">
            <a href="{{ route('weather') }}">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon amber" aria-hidden="true"><i class="bi bi-fuel-pump-fill"></i></span>
            <span class="glass-pill th-badge th-badge-neutral">{{ __('Riel per litre') }}</span>
        </div>
        <span class="th-stat-label">{{ __('Fuel prices') }}</span>
        <span class="th-stat-value">{{ $fuel && $fuel['price'] !== null ? number_format($fuel['price']).' ៛' : '—' }}</span>
        <span class="th-stat-meta">
            @if ($fuel)
                {{ $fuel['label'] }}
                @if ($fuel['change'] !== null && $fuel['change'] !== 0)
                    &middot; <span class="{{ $fuel['change'] > 0 ? 'th-change-up' : 'th-change-down' }}">{{ $fuel['change'] > 0 ? '+' : '-' }} {{ number_format(abs($fuel['change'])) }}</span>
                @elseif ($fuel['change'] === 0)
                    &middot; {{ __('No change') }}
                @endif
            @else
                {{ __('No data') }}
            @endif
        </span>
        <div class="th-stat-foot">
            <a href="{{ route('fuel.index') }}">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon green" aria-hidden="true"><i class="bi bi-currency-exchange"></i></span>
            <span class="glass-pill th-badge th-badge-neutral">USD / KHR</span>
        </div>
        <span class="th-stat-label">{{ __('Exchange Rate') }}</span>
        <span class="th-stat-value">{{ $khrRate ? number_format($khrRate).' ៛' : '—' }}</span>
        <span class="th-stat-meta">{{ $khrRate ? __('1 USD equals').' '.number_format($khrRate).' KHR' : __('Rates unavailable.') }}</span>
        <div class="th-stat-foot">
            <a href="{{ route('currency') }}">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon violet" aria-hidden="true"><i class="bi bi-chat-dots-fill"></i></span>
            @if ($unreadMessages > 0)
                <span class="glass-pill th-badge th-badge-warning">{{ $unreadMessages }}</span>
            @endif
        </div>
        <span class="th-stat-label">{{ __('Messages') }}</span>
        <span class="th-stat-value">{{ $unreadMessages }}</span>
        <span class="th-stat-meta">{{ __('Unread messages') }}</span>
        <div class="th-stat-foot">
            <a href="{{ route('chat.index') }}">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<div class="th-section-head">
    <div>
        <h2 class="th-section-title">{{ __('Quick actions') }}</h2>
        <p class="th-section-sub">{{ __('Jump into a module') }}</p>
    </div>
</div>

<div class="th-module-grid">
    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('fuel.index') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-fuel-pump"></i></span>
        <h3>{{ __('Fuel prices') }}</h3>
        <p>{{ __('Check the latest fuel prices, weekly and monthly trends, and price history by province.') }}</p>
        <span class="th-module-arrow">{{ __('View fuel prices') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('weather') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-cloud-sun"></i></span>
        <h3>{{ __('Weather') }}</h3>
        <p>{{ __('See current weather conditions before you travel.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('currency') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-currency-exchange"></i></span>
        <h3>{{ __('Currency') }}</h3>
        <p>{{ __('Convert between US dollars, Cambodian riel and regional currencies.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('places.index') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-compass"></i></span>
        <h3>{{ __('Explore') }}</h3>
        <p>{{ __('Discover attractions, hotels and emergency contacts across Cambodia.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('chat.index') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-chat-dots"></i></span>
        <h3>{{ __('Chat') }}</h3>
        <p>{{ __('Send messages and stay connected with other travelers.') }}</p>
        <span class="th-module-arrow">{{ __('Start a chat') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('profile.edit') }}#account-settings">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-person-gear"></i></span>
        <h3>{{ __('Your profile') }}</h3>
        <p>{{ __('Update your name, email address and password, or manage your account.') }}</p>
        <span class="th-module-arrow">{{ __('Edit profile') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    @if ($user->isAdmin())
        <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('admin.dashboard') }}">
            <span class="th-module-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
            <h3>{{ __('Admin control center') }}</h3>
            <p>{{ __('Manage users, moderate messages, and oversee all places and fuel prices.') }}</p>
            <span class="th-module-arrow">{{ __('Open admin center') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
        </a>
    @endif
</div>
@endsection
