@extends('layouts.travel')
@section('content')
<div class="mx-auto" style="max-width: 36rem">
    <div class="th-page-head">
        <div>
            <span class="th-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i>{{ __('Explore') }}</span>
            <h1 class="th-page-title">{{ $place->exists ? __('Edit place') : __('Add place') }}</h1>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="glass-card th-card th-card-pad" action="{{ $place->exists ? route('places.update', $place) : route('places.store') }}">
        @csrf
        @if ($place->exists) @method('PUT') @endif

        <div class="th-field">
            <label class="th-label" for="place-type">{{ __('Type') }}</label>
            <input id="place-type" name="type" type="text" value="{{ old('type', $place->exists ? \App\Models\Place::typeLabel($place->type) : '') }}" maxlength="60" class="glass-input th-input" placeholder="{{ __('e.g. Farm, Homestay, Attraction') }}" aria-label="{{ __('Type') }}" required>
            <p class="th-help">{{ __('Write your own category, for example Farm, Homestay or Attraction.') }}</p>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div class="th-field">
            <label class="th-label" for="place-name">{{ __('Name') }}</label>
            <input id="place-name" name="name" value="{{ old('name', $place->name) }}" class="glass-input th-input" placeholder="{{ __('Name') }}" aria-label="{{ __('Name') }}" required>
        </div>

        <div class="th-field">
            <label class="th-label" for="place-province">{{ __('Province') }}</label>
            <select id="place-province" name="province" class="glass-input th-input" aria-label="{{ __('Province') }}">
                @foreach (config('travel.provinces') as $p)
                    <option @selected(old('province', $place->province) === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>

        <div class="th-field">
            <label class="th-label" for="place-description">{{ __('Description') }}</label>
            <textarea id="place-description" name="description" class="glass-input th-input" placeholder="{{ __('Description') }}" aria-label="{{ __('Description') }}">{{ old('description', $place->description) }}</textarea>
        </div>

        <div class="th-field">
            <label class="th-label" for="place-phone">{{ __('Phone') }}</label>
            <input id="place-phone" name="phone" value="{{ old('phone', $place->phone) }}" class="glass-input th-input" placeholder="{{ __('Phone') }}" aria-label="{{ __('Phone') }}">
        </div>

        <div class="th-field">
            <label class="th-label" for="place-address">{{ __('Address') }}</label>
            <div class="th-address-row">
                <input id="place-address" name="address" value="{{ old('address', $place->address) }}" class="glass-input th-input" placeholder="{{ __('e.g. HWHH+QH Serei Saophoan or a street address') }}" aria-label="{{ __('Address') }}"
                    data-geocode-url="{{ route('places.geocode') }}"
                    data-resolving-text="{{ __('Looking up coordinates...') }}"
                    data-resolved-text="{{ __('Coordinates filled from the address.') }}"
                    data-failed-text="{{ __('Could not find coordinates for this address. You can enter them manually or use your current location.') }}">
                <button type="button" id="place-resolve-address" class="th-btn th-btn-sm th-btn-outline">
                    <i class="bi bi-search" aria-hidden="true"></i>{{ __('Find coordinates') }}
                </button>
            </div>
            <p class="th-help">{{ __('Enter an address or Google Plus Code like HWHH+QH Serei Saophoan to fill latitude and longitude automatically.') }}</p>
            <p id="place-address-status" class="th-help" role="status" aria-live="polite"></p>
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <div class="th-field">
            <label class="th-label" for="place-image">{{ __('Place image') }}</label>
            @if ($place->imageUrl())
                <img class="th-place-image-preview" src="{{ $place->imageUrl() }}" alt="{{ $place->name }}">
            @endif
            <input id="place-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="glass-input th-input th-file-input" aria-label="{{ __('Place image') }}">
            <p class="th-help">{{ __('Upload a photo of this place. JPG, PNG or WebP, up to 4 MB.') }}</p>
            <x-input-error :messages="$errors->get('image')" class="mt-2" />
        </div>

        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label" for="place-latitude">{{ __('Latitude') }}</label>
                <input id="place-latitude" name="latitude" type="number" step="0.000001" value="{{ old('latitude', $place->latitude) }}" class="glass-input th-input" placeholder="13.412500" aria-label="{{ __('Latitude') }}">
            </div>
            <div class="th-field">
                <label class="th-label" for="place-longitude">{{ __('Longitude') }}</label>
                <input id="place-longitude" name="longitude" type="number" step="0.000001" value="{{ old('longitude', $place->longitude) }}" class="glass-input th-input" placeholder="103.867000" aria-label="{{ __('Longitude') }}">
            </div>
        </div>
        <p class="th-help">{{ __('Optional - filled automatically from the address, or enter coordinates manually.') }}</p>
        <div class="th-btn-group mt-2">
            <button type="button" id="place-use-location" class="th-btn th-btn-sm th-btn-outline"
                data-locating-text="{{ __('Locating...') }}"
                data-located-text="{{ __('Location captured. You can still adjust the coordinates.') }}"
                data-denied-text="{{ __('Location permission was denied. Enable it in your browser settings and try again.') }}"
                data-unavailable-text="{{ __('Location is unavailable on this device.') }}">
                <i class="bi bi-crosshair" aria-hidden="true"></i>{{ __('Use my current location') }}
            </button>
        </div>
        <p id="place-location-status" class="th-help" role="status" aria-live="polite"></p>

        <div class="th-btn-group">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('Save') }}</button>
            <a class="th-btn th-btn-outline" href="{{ route('places.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
@endsection
