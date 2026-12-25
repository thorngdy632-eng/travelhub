@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i>{{ __('Explore') }}</span>
        <h1 class="th-page-title">{{ __('Explore') }}</h1>
        <p class="th-page-sub">{{ __('Discover attractions, hotels and emergency contacts across Cambodia.') }}</p>
    </div>
    @can('create', \App\Models\Place::class)
        <a class="th-btn th-btn-accent" href="{{ route('places.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('Add place') }}
        </a>
    @endcan
</div>

@php
    $userHasLocation = auth()->user()?->hasLocation() ?? false;
@endphp

<form class="glass-card th-card th-filter-card">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-xl-3">
            <label class="th-label" for="places-q">{{ __('Search destination') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="places-q" name="q" value="{{ request('q') }}" class="glass-input th-input" placeholder="{{ __('Search destination') }}" aria-label="{{ __('Search destination') }}">
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <label class="th-label" for="places-type">{{ __('Type') }}</label>
            <select id="places-type" name="type" class="glass-input th-input" aria-label="{{ __('Type') }}">
                <option value="">{{ __('All types') }}</option>
                @foreach (\App\Models\Place::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ \App\Models\Place::typeLabel($key) }}</option>
                @endforeach
                @foreach ($customTypes ?? [] as $customType)
                    <option value="{{ $customType }}" @selected(request('type') === $customType)>{{ \App\Models\Place::typeLabel($customType) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6 col-xl-2">
            <label class="th-label" for="places-province">{{ __('Province') }}</label>
            <select id="places-province" name="province" class="glass-input th-input" aria-label="{{ __('Province') }}">
                <option value="">{{ __('All provinces') }}</option>
                @foreach (config('travel.provinces') as $p)
                    <option @selected(request('province') === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6 col-xl-2">
            <div class="th-field mb-0 th-check-field">
                <label class="th-check">
                    <input type="checkbox" name="favorites" value="1" @checked(request('favorites'))>
                    <span>{{ __('Favorites only') }}</span>
                </label>
            </div>
        </div>
        <div class="col-12 col-xl-2">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-block">
                <i class="bi bi-search" aria-hidden="true"></i>{{ __('Search') }}
            </button>
        </div>
    </div>
</form>

<div class="glass-card th-card th-location-bar" @if (! $userHasLocation) data-location-missing @endif>
    <div class="th-location-copy">
        <span class="th-location-icon" aria-hidden="true"><i class="bi bi-crosshair"></i></span>
        <div>
            <strong>{{ __('Your location') }}</strong>
            <p data-location-status>
                @if ($userHasLocation)
                    {{ __('Distances and fuel estimates are calculated from your saved location.') }}
                @else
                    {{ __('Enable location access to see distances, fuel costs and weather for each place.') }}
                @endif
            </p>
        </div>
    </div>
    <button type="button" class="th-btn th-btn-sm th-btn-outline" data-locate-location
        data-locating-text="{{ __('Locating...') }}"
        data-denied-text="{{ __('Location permission was denied. Enable it in your browser settings and try again.') }}"
        data-unavailable-text="{{ __('Location is unavailable on this device.') }}"
        data-saved-text="{{ __('Location updated. Refreshing...') }}">
        <i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $userHasLocation ? __('Update location') : __('Use my location') }}
    </button>
</div>
<p class="th-location-note">{{ __('Fuel estimates are one-way using the latest regular fuel price in each province. Motorbike: :motorbike L/100 km · Car: :car L/100 km.', ['motorbike' => config('travel.vehicle_fuel_rates.motorbike'), 'car' => config('travel.vehicle_fuel_rates.car')]) }}</p>

<div class="th-places-grid">
    @forelse ($places as $place)
        @php
            $typeClass = $place->type === 'hotel' ? 'hotel' : ($place->type === 'emergency' ? 'emergency' : '');
            $typeIcon = $place->type === 'hotel' ? 'bi-building' : ($place->type === 'emergency' ? 'bi-telephone' : 'bi-geo-alt');
            $insight = $placeInsights[$place->id] ?? null;
        @endphp
        <article class="glass-card th-card th-card-hover th-place-card">
            <div class="th-place-cover {{ $typeClass }}{{ $place->imageUrl() ? ' has-image' : '' }}">
                @if ($place->imageUrl())
                    <img class="th-place-cover-img" src="{{ $place->imageUrl() }}" alt="{{ $place->name }}" loading="lazy">
                @else
                    <i class="bi {{ $typeIcon }}" aria-hidden="true"></i>
                @endif
                <span class="glass-pill th-badge">{{ \App\Models\Place::typeLabel($place->type) }}</span>
            </div>
            <div class="th-place-body">
                <h2 class="th-place-title">{{ $place->name }}</h2>
                <div class="th-place-meta">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <span>{{ $place->province }}</span>
                </div>
                @if ($place->owner)
                    <div class="th-place-owner">
                        <i class="bi bi-person-check" aria-hidden="true"></i>
                        <span>{{ __('Posted by') }} {{ $place->owner->name }}</span>
                        <span class="glass-pill th-badge th-badge-neutral">{{ $place->owner->roleLabel() }}</span>
                    </div>
                @endif
                <p class="th-place-desc">{{ $place->description }}</p>
                @if ($insight)
                    <div class="th-place-insights">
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
                <div class="th-place-info">
                    @if ($place->phone)
                        <a href="tel:{{ $place->phone }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $place->phone }}</a>
                    @endif
                </div>
                <div class="th-place-actions">
                    <a class="glass-btn-primary th-btn th-btn-sm th-btn-primary" href="{{ route('places.show', $place) }}">
                        <i class="bi bi-eye" aria-hidden="true"></i>{{ __('View details') }}
                    </a>
                    <form method="POST" action="{{ route('places.favorite', $place) }}">
                        @csrf
                        <button type="submit" class="th-btn th-btn-sm {{ $place->is_favorite ? 'th-btn-accent' : 'th-btn-outline' }}">
                            <i class="bi {{ $place->is_favorite ? 'bi-bookmark-fill' : 'bi-bookmark' }}" aria-hidden="true"></i>
                            {{ $place->is_favorite ? __('Saved') : __('Save') }}
                        </button>
                    </form>
                    @can('update', $place)
                        <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('places.edit', $place) }}">
                            <i class="bi bi-pencil" aria-hidden="true"></i>{{ __('Edit') }}
                        </a>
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
        </article>
    @empty
        <div class="glass-card th-card th-places-empty">
            <div class="th-empty">
                <i class="bi bi-search" aria-hidden="true"></i>
                <p>{{ __('No places match your search.') }}</p>
            </div>
        </div>
    @endforelse
</div>
<div class="mt-3">{{ $places->links('pagination::bootstrap-5') }}</div>
@endsection
