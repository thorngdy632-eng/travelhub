@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}</span>
        <h1 class="th-page-title">{{ __('System overview') }}</h1>
        <p class="th-page-sub">{{ __('Full control over users, places, fuel prices and messages.') }}</p>
    </div>
    <div class="th-btn-group">
        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('places.create') }}">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Add place') }}
        </a>
        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('fuel.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('Add fuel price') }}
        </a>
        <a class="glass-btn-primary th-btn th-btn-sm th-btn-primary" href="{{ route('admin.users.index') }}">
            <i class="bi bi-people" aria-hidden="true"></i>{{ __('Manage users') }}
        </a>
    </div>
</div>

<div class="th-stats-grid">
    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon blue" aria-hidden="true"><i class="bi bi-people-fill"></i></span>
        </div>
        <span class="th-stat-label">{{ __('Total users') }}</span>
        <span class="th-stat-value">{{ number_format($stats['users']) }}</span>
        <span class="th-stat-meta th-admin-stat-meta">
            {{ __('Admins') }}: {{ number_format($stats['admins']) }} &middot;
            {{ __('Local people') }}: {{ number_format($stats['locals']) }} &middot;
            {{ __('Travelers') }}: {{ number_format($stats['travelers']) }}
        </span>
        <div class="th-stat-foot">
            <a href="{{ route('admin.users.index') }}">{{ __('Manage users') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon green" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
        </div>
        <span class="th-stat-label">{{ __('Places') }}</span>
        <span class="th-stat-value">{{ number_format($stats['places']) }}</span>
        <span class="th-stat-meta">{{ __('All provinces') }}</span>
        <div class="th-stat-foot">
            <a href="{{ route('places.index') }}">{{ __('Explore') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon violet" aria-hidden="true"><i class="bi bi-chat-dots-fill"></i></span>
        </div>
        <span class="th-stat-label">{{ __('Messages') }}</span>
        <span class="th-stat-value">{{ number_format($stats['messages']) }}</span>
        <span class="th-stat-meta">{{ number_format($stats['unread_messages']) }} {{ __('Unread messages') }}</span>
        <div class="th-stat-foot">
            <a href="{{ route('admin.messages') }}">{{ __('Message moderation') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>

    <div class="glass-card th-card th-card-hover th-stat">
        <div class="th-stat-top">
            <span class="th-stat-icon amber" aria-hidden="true"><i class="bi bi-fuel-pump-fill"></i></span>
        </div>
        <span class="th-stat-label">{{ __('Fuel records') }}</span>
        <span class="th-stat-value">{{ number_format($stats['fuel_records']) }}</span>
        <span class="th-stat-meta">{{ __('All provinces') }}</span>
        <div class="th-stat-foot">
            <a href="{{ route('fuel.index') }}">{{ __('Fuel prices') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<div class="th-section-head">
    <div>
        <h2 class="th-section-title">{{ __('Admin tools') }}</h2>
        <p class="th-section-sub">{{ __('Manage users, moderate messages, places and fuel prices.') }}</p>
    </div>
</div>

<div class="th-module-grid">
    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('admin.users.index') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
        <h3>{{ __('Manage users') }}</h3>
        <p>{{ __('Change roles, review accounts, and remove users.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('admin.messages') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
        <h3>{{ __('Message moderation') }}</h3>
        <p>{{ __('Review and remove recent messages across the app.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('places.create') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
        <h3>{{ __('Add place') }}</h3>
        <p>{{ __('Publish a new place for travelers.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>

    <a class="glass-card th-card th-card-hover th-module-card" href="{{ route('fuel.create') }}">
        <span class="th-module-icon" aria-hidden="true"><i class="bi bi-fuel-pump"></i></span>
        <h3>{{ __('Add fuel price') }}</h3>
        <p>{{ __('Update fuel prices for any province.') }}</p>
        <span class="th-module-arrow">{{ __('View details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>
</div>

<div class="th-section-head">
    <div>
        <h2 class="th-section-title">{{ __('Recent messages') }}</h2>
    </div>
    <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.messages') }}">
        {{ __('Message moderation') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </a>
</div>

<div class="glass-card th-card th-users-card">
    <div class="th-table-wrap">
        <table class="table th-table align-middle">
            <thead>
                <tr>
                    <th>{{ __('Sender') }}</th>
                    <th>{{ __('Receiver') }}</th>
                    <th>{{ __('Message') }}</th>
                    <th>{{ __('Sent') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentMessages as $message)
                    <tr>
                        <td><strong>{{ $message->sender?->name ?? __('Deleted user') }}</strong></td>
                        <td><strong>{{ $message->receiver?->name ?? __('Deleted user') }}</strong></td>
                        <td><span class="th-message-preview">{{ $message->preview }}</span></td>
                        <td>{{ $message->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="th-empty">
                                <i class="bi bi-chat-square-dots" aria-hidden="true"></i>
                                <p>{{ __('No messages found.') }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
