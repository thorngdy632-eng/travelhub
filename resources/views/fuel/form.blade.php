@extends('layouts.travel')
@section('content')
<div class="mx-auto" style="max-width: 34rem">
    <div class="th-page-head">
        <div>
            <span class="th-eyebrow"><i class="bi bi-fuel-pump" aria-hidden="true"></i>{{ __('Fuel Prices') }}</span>
            <h1 class="th-page-title">{{ $fuel->exists ? __('Edit price') : __('Add price') }}</h1>
        </div>
    </div>

    <form method="POST" class="glass-card th-card th-card-pad" action="{{ $fuel->exists ? route('fuel.update', $fuel) : route('fuel.store') }}">
        @csrf
        @if ($fuel->exists) @method('PUT') @endif

        <div class="th-field">
            <label class="th-label" for="province">{{ __('Province') }}</label>
            <select id="province" name="province" class="glass-input th-input">
                @foreach (config('travel.provinces') as $p)
                    <option @selected(old('province', $fuel->province ?? config('travel.city')) === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>

        <div class="th-field">
            <label class="th-label" for="fuel_type">{{ __('Fuel type') }}</label>
            <select id="fuel_type" name="fuel_type" class="glass-input th-input">
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected(old('fuel_type', $fuel->fuel_type?->value) === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="th-field">
            <label class="th-label" for="price">{{ __('Price (riel per litre)') }}</label>
            <input id="price" type="number" name="price" value="{{ old('price', $fuel->price) }}" class="glass-input th-input" required>
        </div>

        <div class="th-field">
            <label class="th-label" for="record_date">{{ __('Date') }}</label>
            <input id="record_date" type="date" name="record_date" value="{{ old('record_date', $fuel->record_date?->toDateString()) }}" class="glass-input th-input" required>
        </div>

        <div class="th-btn-group">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('Save price') }}</button>
            <a class="th-btn th-btn-outline" href="{{ route('fuel.index', ['province' => $fuel->province ?? config('travel.city')]) }}">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
@endsection
