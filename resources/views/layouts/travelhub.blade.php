<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="auth-user-id" content="{{ auth()->id() }}">
        <meta name="notifications-summary-url" content="{{ route('notifications.summary') }}">
    @endauth
    <title>@yield('title', 'TravelHub Cambodia')</title>
    @include('partials.theme')
</head>
<body class="app-body {{ request()->routeIs('chat.*') ? 'th-body-chat' : '' }}">
@include('partials.glass-orbs')
@php
    $currentUser = auth()->user();
    $recentNotifications = $currentUser ? $currentUser->notifications()->latest()->limit(6)->get() : collect();
    $unreadCount = $currentUser ? $currentUser->unreadNotifications()->count() : 0;
    $notificationSenders = $currentUser && $recentNotifications->isNotEmpty()
        ? \App\Models\User::whereIn(
            'id',
            $recentNotifications->map(fn ($notification) => (int) data_get($notification->data, 'sender_id'))->filter()->unique()->values()
        )->pluck('name', 'id')
        : collect();
@endphp
<header class="th-header glass-nav">
    <div class="container">
        <div class="th-topbar">
            @include('partials.logo')

            <form class="th-search glass-input" action="{{ route('places.index') }}" method="GET" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ request()->routeIs('places.index') ? request('q') : '' }}" placeholder="{{ __('Search TravelHub') }}" aria-label="{{ __('Search TravelHub') }}">
            </form>

            <div class="th-actions">
                @include('partials.language')

                @if ($currentUser)
                    <div class="dropdown">
                        <button class="th-icon-btn glass-pill" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="{{ __('Notifications') }}" data-notification-bell>
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <span class="th-notif-dot" data-notification-badge @if ($unreadCount === 0) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end th-dropdown th-notif-menu" data-notification-menu>
                            <div class="th-dropdown-head">
                                <span>{{ __('Notifications') }}</span>
                                <span class="glass-pill th-badge" data-notification-pill @if ($unreadCount === 0) hidden @endif>{{ $unreadCount }}</span>
                            </div>
                            <div data-notification-items data-empty-text="{{ __('No notifications yet.') }}">
                                @forelse ($recentNotifications as $notification)
                                    @php
                                        $notificationSenderId = (int) data_get($notification->data, 'sender_id');
                                        $notificationSenderName = $notificationSenders[$notificationSenderId] ?? null;
                                    @endphp
                                    <a class="th-notif-item {{ $notification->read_at ? '' : 'is-unread' }}" href="{{ $notificationSenderId ? route('chat.show', $notificationSenderId) : route('chat.index') }}">
                                        <span class="th-notif-icon" aria-hidden="true"><i class="bi bi-chat-dots"></i></span>
                                        <span>
                                            <strong>{{ $notificationSenderName ? __(':name sent you a message', ['name' => $notificationSenderName]) : __('New message') }}</strong>
                                            <small>{{ $notification->created_at->diffForHumans() }}</small>
                                        </span>
                                    </a>
                                @empty
                                    <div class="th-dropdown-empty">
                                        <i class="bi bi-bell-slash" aria-hidden="true"></i>
                                        <span>{{ __('No notifications yet.') }}</span>
                                    </div>
                                @endforelse
                            </div>
                            <a class="th-dropdown-foot" data-notification-footer href="{{ route('chat.index') }}" @if ($recentNotifications->isEmpty()) hidden @endif>
                                {{ __('View messages') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>

                    <div class="dropdown">
                        <button class="th-avatar-btn glass-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ $currentUser->name }}">
                            @if ($currentUser->avatar)
                                <img class="th-avatar" src="{{ asset('storage/'.$currentUser->avatar) }}" alt="{{ __('Profile photo') }}">
                            @else
                                <span class="th-avatar th-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
                            @endif
                            <span class="th-avatar-meta d-none d-sm-flex">
                                <strong>{{ $currentUser->name }}</strong>
                                <small>{{ $currentUser->roleLabel() }}</small>
                            </span>
                            <i class="bi bi-chevron-down th-avatar-chevron d-none d-sm-inline" aria-hidden="true"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end th-dropdown th-user-menu">
                            <div class="th-user-head">
                                @if ($currentUser->avatar)
                                    <img class="th-avatar" src="{{ asset('storage/'.$currentUser->avatar) }}" alt="{{ __('Profile photo') }}">
                                @else
                                    <span class="th-avatar th-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
                                @endif
                                <div>
                                    <strong>{{ $currentUser->name }}</strong>
                                    <small>{{ $currentUser->email }}</small>
                                </div>
                            </div>
                            <div class="th-dropdown-divider"></div>
                            <a class="th-dropdown-item" href="{{ route('profile.edit') }}">
                                <i class="bi bi-person" aria-hidden="true"></i>{{ __('Profile') }}
                            </a>
                            <a class="th-dropdown-item" href="{{ route('profile.edit') }}#account-settings">
                                <i class="bi bi-gear" aria-hidden="true"></i>{{ __('Settings') }}
                            </a>
                            <a class="th-dropdown-item" href="{{ route('2fa.show') }}">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Security') }}
                            </a>
                            @can('viewAny', App\Models\User::class)
                                <a class="th-dropdown-item" href="{{ route('admin.dashboard') }}">
                                    <i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}
                                </a>
                            @endcan
                            <div class="th-dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="th-dropdown-item th-item-danger">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('Log Out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @auth
            <nav class="th-subbar glass-nav" aria-label="{{ __('Dashboard') }}">
                <div class="th-mainnav">
                    <a class="th-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i>{{ __('Dashboard') }}
                    </a>
                    <a class="th-nav-link {{ request()->routeIs('places.*') ? 'active' : '' }}" href="{{ route('places.index') }}">
                        <i class="bi bi-compass" aria-hidden="true"></i>{{ __('Explore') }}
                    </a>
                    <a class="th-nav-link {{ request()->routeIs('weather*') ? 'active' : '' }}" href="{{ route('weather') }}">
                        <i class="bi bi-cloud-sun" aria-hidden="true"></i>{{ __('Weather') }}
                    </a>
                    <a class="th-nav-link {{ request()->routeIs('fuel.*') ? 'active' : '' }}" href="{{ route('fuel.index') }}">
                        <i class="bi bi-fuel-pump" aria-hidden="true"></i>{{ __('Fuel') }}
                    </a>
                    <a class="th-nav-link {{ request()->routeIs('currency*') ? 'active' : '' }}" href="{{ route('currency') }}">
                        <i class="bi bi-currency-exchange" aria-hidden="true"></i>{{ __('Currency') }}
                    </a>
                    <a class="th-nav-link {{ request()->routeIs('chat.*') ? 'active' : '' }}" href="{{ route('chat.index') }}">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i>{{ __('Chat') }}
                    </a>
                    @can('viewAny', App\Models\User::class)
                        <a class="th-nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin') }}
                        </a>
                    @endcan
                </div>
            </nav>
        @endauth
    </div>
</header>

<main class="container th-main">
    @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent']))
        <div class="th-alert th-alert-success" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>{{ __(session('status')) }}</span>
        </div>
    @endif
    @if ($errors->any() && ! request()->routeIs('profile.edit'))
        <div class="th-alert th-alert-danger" role="alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif
    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
