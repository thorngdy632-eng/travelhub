@extends('layouts.travel')
@section('content')
<form method="POST" class="card card-body mx-auto" style="max-width:30rem" action="{{ $fuel->exists ? route('fuel.update', $fuel) : route('fuel.store') }}">
    @csrf @if ($fuel->exists) @method('PUT') @endif
    <label>Province <select name="province" class="form-select mb-2">
        @foreach (config('travel.provinces') as $p) <option @selected(old('province', $fuel->province ?? config('travel.city')) === $p)>{{ $p }}</option> @endforeach
    </select></label>
    <label>Fuel type <select name="fuel_type" class="form-select mb-2">
        @foreach ($types as $t) <option value="{{ $t->value }}" @selected(old('fuel_type', $fuel->fuel_type?->value) === $t->value)>{{ $t->label() }}</option> @endforeach
    </select></label>
    <label>Price (riel per litre) <input type="number" name="price" value="{{ old('price', $fuel->price) }}" class="form-control mb-2" required></label>
    <label>Date <input type="date" name="record_date" value="{{ old('record_date', $fuel->record_date?->toDateString()) }}" class="form-control mb-3" required></label>
    <button class="btn btn-primary">Save price</button>
</form>
@endsection
