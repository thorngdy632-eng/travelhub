@extends('layouts.travel')
@section('content')
@php
    $typeClass = $place->type === 'hotel' ? 'hotel' : ($place->type === 'emergency' ? 'emergency' : '');
    $typeIcon = $place->type === 'hotel' ? 'bi-building' : ($place->type === 'emergency' ? 'bi-telephone' : 'bi-geo-alt');
    $coords = $place->coordinates();
@endphp
<div class="th-place-detail">
    <div class="th-page-head">
        <div>
            <span class="th-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i>{{ \App\Models\Place::typeLabel($place->type) }}</span>
            <h1 class="th-page-title">{{ $place->name }}</h1>
            <p class="th-page-sub"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $place->province }}</p>
        </div>
        <div class="th-btn-group">
            <a href="{{ route('places.index') }}" class="th-btn th-btn-sm th-btn-outline">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back to Explore') }}
            </a>
            @if ($coords)
                <a href="https://www.google.com/maps/search/?api=1&query={{ number_format($coords['lat'], 6, '.', '') }},{{ number_format($coords['lng'], 6, '.', '') }}" target="_blank" rel="noopener noreferrer" class="th-btn th-btn-sm th-btn-outline">
                    <i class="bi bi-map" aria-hidden="true"></i>{{ __('View on map') }}
                </a>
            @endif
            @can('update', $place)
                <a href="{{ route('places.edit', $place) }}" class="th-btn th-btn-sm th-btn-outline">
                    <i class="bi bi-pencil" aria-hidden="true"></i>{{ __('Edit place') }}
                </a>
            @endcan
            @can('delete', $place)
                <form method="POST" action="{{ route('places.destroy', $place) }}" data-confirm="{{ __('Delete this place?') }}" onsubmit="return confirm(this.dataset.confirm)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="th-btn th-btn-sm th-btn-danger">
                        <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete') }}
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <div class="th-place-detail-grid">
        <article class="glass-card th-card th-card-pad th-place-detail-card">
            <div class="th-place-cover th-place-detail-cover {{ $typeClass }}{{ $place->imageUrl() ? ' has-image' : '' }}">
                @if ($place->imageUrl())
                    <img class="th-place-cover-img" src="{{ $place->imageUrl() }}" alt="{{ $place->name }}">
                @else
                    <i class="bi {{ $typeIcon }}" aria-hidden="true"></i>
                @endif
                <span class="glass-pill th-badge">{{ \App\Models\Place::typeLabel($place->type) }}</span>
            </div>

            <h2>{{ __('About this place') }}</h2>
            <p>{{ $place->description ?: __('No description provided.') }}</p>
            @if ($place->address)
                <p class="th-place-address"><i class="bi bi-geo-alt" aria-hidden="true"></i><span>{{ $place->address }}</span></p>
            @endif

            <div class="th-place-info">
                @if ($place->phone)
                    <a href="tel:{{ $place->phone }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $place->phone }}</a>
                @endif
            </div>

            @if ($insight)
                <div class="th-place-insights th-place-insights-lg">
                    @if ($insight['distance_km'] !== null)
                        <div class="th-place-insight">
                            <i class="bi bi-signpost-split" aria-hidden="true"></i>
                            <span>{{ __('Distance from you') }}: <strong>{{ number_format($insight['distance_km'], 1) }} km</strong></span>
                        </div>
                        @foreach (['motorbike' => ['label' => __('Motorbike'), 'icon' => 'bi-bicycle'], 'car' => ['label' => __('Car'), 'icon' => 'bi-car-front']] as $mode => $meta)
                            @php $estimate = $insight['fuel'][$mode] ?? null; @endphp
                            @if ($estimate && $estimate['litres'] !== null)
                                <div class="th-place-insight">
                                    <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
                                    <span>
                                        {{ __('Fuel estimate') }} ({{ $meta['label'] }}): <strong>{{ number_format($estimate['litres'], 2) }} L</strong>
                                        @if ($estimate['cost'] !== null)
                                            &middot; ≈ <strong>{{ number_format($estimate['cost']) }} ៛</strong>
                                            @if ($insight['fuel_price'] !== null)
                                                <small>({{ number_format($insight['fuel_price']) }} ៛/L)</small>
                                            @endif
                                        @endif
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    @else
                        <div class="th-place-insight is-muted">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span>{{ __('Save your location to see distance and fuel cost.') }}</span>
                        </div>
                    @endif
                    @if (! empty($insight['weather']))
                        <div class="th-place-insight">
                            <img class="th-place-weather-icon" src="https://openweathermap.org/img/wn/{{ $insight['weather']['icon'] }}@2x.png" alt="" width="28" height="28" loading="lazy">
                            <span>{{ __('Weather at destination') }}: <strong>{{ $insight['weather']['temp'] }}°C</strong> &middot; {{ __($insight['weather']['description']) }}</span>
                        </div>
                    @else
                        <div class="th-place-insight is-muted">
                            <i class="bi bi-cloud-slash" aria-hidden="true"></i>
                            <span>{{ __('Weather unavailable.') }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('places.favorite', $place) }}" class="mt-2">
                @csrf
                <button type="submit" class="th-btn th-btn-sm {{ $isFavorite ? 'th-btn-accent' : 'th-btn-outline' }}">
                    <i class="bi bi-bookmark{{ $isFavorite ? '-fill' : '' }}" aria-hidden="true"></i>
                    {{ $isFavorite ? __('Saved') : __('Save') }}
                </button>
            </form>
        </article>

        <aside class="glass-card th-card th-card-pad th-place-contact-card">
            @if ($place->owner)
                <span class="th-eyebrow"><i class="bi bi-person-check" aria-hidden="true"></i>{{ __('Local person') }}</span>
                <div class="th-place-owner-profile">
                    @if ($place->owner->avatar)
                        <img class="th-place-owner-avatar" src="{{ asset('storage/'.$place->owner->avatar) }}" alt="{{ __('Profile photo') }}">
                    @else
                        <span class="th-place-owner-avatar th-place-owner-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($place->owner->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <strong>{{ $place->owner->name }}</strong>
                        <small>{{ $place->owner->roleLabel() }}</small>
                    </div>
                </div>
                <p class="th-help">{{ __('Ask questions, request directions or plan your visit by chat.') }}</p>

                @if ($place->owner->id !== auth()->id())
                    <a class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block" href="{{ route('chat.show', $place->owner) }}">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i>{{ __('Contact local person') }}
                    </a>
                    <p class="th-help">{{ __('Send text, voice messages, photos or videos in chat.') }}</p>
                @else
                    <p class="th-help">{{ __('This place is published from your local person account.') }}</p>
                @endif
            @else
                <span class="th-eyebrow"><i class="bi bi-info-circle" aria-hidden="true"></i>{{ __('Place information') }}</span>
                <p class="th-help">{{ __('This place has no local contact yet.') }}</p>
            @endif
            <div class="th-place-contact-meta">
                <span><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $place->province }}</span>
                @if ($place->owner)
                    <span><i class="bi bi-person-badge" aria-hidden="true"></i> {{ __('Posted by') }} {{ $place->owner->name }}</span>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
