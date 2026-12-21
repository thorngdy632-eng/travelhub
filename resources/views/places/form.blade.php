@extends('layouts.travel')
@section('content')
<h1 class="h4 mb-3">{{ $place->exists ? __('Edit place') : __('Add place') }}</h1>
<form method="POST" class="card card-body mx-auto gap-2" style="max-width:32rem" action="{{ $place->exists ? route('places.update', $place) : route('places.store') }}">
    @csrf
    @if ($place->exists) @method('PUT') @endif
    <select name="type" class="form-select" aria-label="{{ __('Type') }}">
        @foreach (\App\Models\Place::TYPES as $key => $label)
            <option value="{{ $key }}" @selected(old('type', $place->type) === $key)>{{ \App\Models\Place::typeLabel($key) }}</option>
        @endforeach
    </select>
    <input name="name" value="{{ old('name', $place->name) }}" class="form-control" placeholder="{{ __('Name') }}" aria-label="{{ __('Name') }}" required>
    <select name="province" class="form-select" aria-label="{{ __('Province') }}">
        @foreach (config('travel.provinces') as $p)
            <option @selected(old('province', $place->province) === $p)>{{ $p }}</option>
        @endforeach
    </select>
    <textarea name="description" class="form-control" placeholder="{{ __('Description') }}" aria-label="{{ __('Description') }}">{{ old('description', $place->description) }}</textarea>
    <input name="phone" value="{{ old('phone', $place->phone) }}" class="form-control" placeholder="{{ __('Phone') }}" aria-label="{{ __('Phone') }}">
    <input name="price_usd" type="number" step="0.01" value="{{ old('price_usd', $place->price_usd) }}" class="form-control" placeholder="{{ __('Price in USD (hotels)') }}" aria-label="{{ __('Price in USD (hotels)') }}">
    <div class="d-flex gap-2">
        <button class="btn btn-primary">{{ __('Save') }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('places.index') }}">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
