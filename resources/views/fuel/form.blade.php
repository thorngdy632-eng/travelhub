@extends('layouts.travel')
@section('content')
<h1 class="h4 mb-3">{{ $fuel->exists ? __('Edit price') : __('Add price') }}</h1>
<form method="POST" class="card card-body mx-auto" style="max-width:30rem" action="{{ $fuel->exists ? route('fuel.update', $fuel) : route('fuel.store') }}">
    @csrf
    @if ($fuel->exists) @method('PUT') @endif
    <label class="form-label">{{ __('Province') }}
        <select name="province" class="form-select mb-2">
            @foreach (config('travel.provinces') as $p)
                <option @selected(old('province', $fuel->province ?? config('travel.city')) === $p)>{{ $p }}</option>
            @endforeach
        </select>
    </label>
    <label class="form-label">{{ __('Fuel type') }}
        <select name="fuel_type" class="form-select mb-2">
            @foreach ($types as $t)
                <option value="{{ $t->value }}" @selected(old('fuel_type', $fuel->fuel_type?->value) === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </label>
    <label class="form-label">{{ __('Price (riel per litre)') }}
        <input type="number" name="price" value="{{ old('price', $fuel->price) }}" class="form-control mb-2" required>
    </label>
    <label class="form-label">{{ __('Date') }}
        <input type="date" name="record_date" value="{{ old('record_date', $fuel->record_date?->toDateString()) }}" class="form-control mb-3" required>
    </label>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">{{ __('Save price') }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('fuel.index', ['province' => $fuel->province ?? config('travel.city')]) }}">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
