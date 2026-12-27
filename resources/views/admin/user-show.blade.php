@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}</span>
        <h1 class="th-page-title">{{ __('User profile') }}</h1>
        <p class="th-page-sub">{{ __('View account details and manage this user.') }}</p>
    </div>
    <div class="th-btn-group">
        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.users.index') }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back') }}
        </a>
        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.users.reset-password.form', $user) }}">
            <i class="bi bi-key" aria-hidden="true"></i>{{ __('Reset Password') }}
        </a>
        @if (! $user->hasVerifiedEmail())
            <form method="POST" action="{{ route('admin.users.verify-email', $user) }}">
                @csrf
                <button type="submit" class="th-btn th-btn-sm th-btn-outline">
                    <i class="bi bi-envelope-check" aria-hidden="true"></i>{{ __('Verify email') }}
                </button>
            </form>
        @endif
        @can('delete', $user)
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="{{ __('Delete this user?') }}" onsubmit="return confirm(this.dataset.confirm)">
                @csrf
                @method('DELETE')
                <button type="submit" class="th-btn th-btn-sm th-btn-danger">
                    <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete') }}
                </button>
            </form>
        @endcan
    </div>
</div>

<div class="th-profile-wrap">
    <div class="glass-card th-card th-card-pad th-profile-card">
        <div class="th-place-owner-profile">
            <span class="th-place-owner-avatar th-place-owner-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <strong>{{ $user->name }}</strong>
                <small>{{ $user->email }}</small>
            </div>
            <span class="glass-pill th-badge {{ $user->role === 'admin' ? '' : 'th-badge-success' }}">{{ $user->roleLabel() }}</span>
            <span class="glass-pill th-badge {{ $user->hasVerifiedEmail() ? 'th-badge-success' : 'th-badge-warning' }}">
                {{ $user->hasVerifiedEmail() ? __('Email verified') : __('Not verified') }}
            </span>
        </div>
    </div>

    <div class="th-stats-grid">
        <div class="glass-card th-card th-stat">
            <div class="th-stat-top">
                <span class="th-stat-icon green" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
            </div>
            <span class="th-stat-label">{{ __('Places shared') }}</span>
            <span class="th-stat-value">{{ number_format($stats['places']) }}</span>
        </div>
        <div class="glass-card th-card th-stat">
            <div class="th-stat-top">
                <span class="th-stat-icon blue" aria-hidden="true"><i class="bi bi-chat-dots-fill"></i></span>
            </div>
            <span class="th-stat-label">{{ __('Messages sent') }}</span>
            <span class="th-stat-value">{{ number_format($stats['messages_sent']) }}</span>
        </div>
        <div class="glass-card th-card th-stat">
            <div class="th-stat-top">
                <span class="th-stat-icon violet" aria-hidden="true"><i class="bi bi-bookmark-fill"></i></span>
            </div>
            <span class="th-stat-label">{{ __('Favorites') }}</span>
            <span class="th-stat-value">{{ number_format($stats['favorites']) }}</span>
        </div>
        <div class="glass-card th-card th-stat">
            <div class="th-stat-top">
                <span class="th-stat-icon amber" aria-hidden="true"><i class="bi bi-calendar-event-fill"></i></span>
            </div>
            <span class="th-stat-label">{{ __('Joined') }}</span>
            <span class="th-stat-value">{{ $user->created_at?->format('d M Y') ?? '—' }}</span>
        </div>
    </div>

    <div class="glass-card th-card th-card-pad">
        <h2 class="th-section-title mb-3">{{ __('Account details') }}</h2>
        <div class="th-table-wrap">
            <table class="table th-table align-middle">
                <tbody>
                    <tr>
                        <th class="text-nowrap">{{ __('Email') }}</th>
                        <td>{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <th class="text-nowrap">{{ __('Role') }}</th>
                        <td>{{ $user->roleLabel() }}</td>
                    </tr>
                    <tr>
                        <th class="text-nowrap">{{ __('Joined') }}</th>
                        <td>{{ $user->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th class="text-nowrap">{{ __('Verification') }}</th>
                        <td>{{ $user->hasVerifiedEmail() ? __('Email verified') : __('Not verified') }}</td>
                    </tr>
                    <tr>
                        <th class="text-nowrap">{{ __('Location') }}</th>
                        <td>
                            @if ($user->hasLocation())
                                {{ number_format((float) $user->latitude, 6, '.', '') }}, {{ number_format((float) $user->longitude, 6, '.', '') }}
                                @if ($user->location_accuracy)
                                    <small class="d-block text-muted">± {{ number_format((float) $user->location_accuracy, 1) }} m</small>
                                @endif
                            @else
                                {{ __('No location shared.') }}
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="glass-card th-card th-card-pad">
        <h2 class="th-section-title mb-3">{{ __('Recent places') }}</h2>
        @if ($recentPlaces->isEmpty())
            <div class="th-empty">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <p>{{ __('No places shared yet.') }}</p>
            </div>
        @else
            <div class="th-table-wrap">
                <table class="table th-table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Province') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPlaces as $place)
                            <tr>
                                <td><strong>{{ $place->name }}</strong></td>
                                <td>{{ $place->province }}</td>
                                <td><span class="glass-pill th-badge th-badge-neutral">{{ \App\Models\Place::typeLabel($place->type) }}</span></td>
                                <td class="text-end">
                                    <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('places.show', $place) }}">
                                        {{ __('View details') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
