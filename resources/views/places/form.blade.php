@extends('layouts.travel')
@section('content')
<form method="POST" class="card card-body mx-auto gap-2" style="max-width:32rem" action="{{ $place->exists ? route('places.update', $place) : route('places.store') }}">
    @csrf @if ($place->exists) @method('PUT') @endif
    <select name="type" class="form-select">@foreach (\App\Models\Place::TYPES as $key => $label) <option value="{{ $key }}" @selected(old('type', $place->type) === $key)>{{ $label }}</option> @endforeach</select>
    <input name="name" value="{{ old('name', $place->name) }}" class="form-control" placeholder="Name" required>
    <select name="province" class="form-select">@foreach (config('travel.provinces') as $p) <option @selected(old('province', $place->province) === $p)>{{ $p }}</option> @endforeach</select>
    <textarea name="description" class="form-control" placeholder="Description">{{ old('description', $place->description) }}</textarea>
    <input name="phone" value="{{ old('phone', $place->phone) }}" class="form-control" placeholder="Phone">
    <input name="price_usd" type="number" step="0.01" value="{{ old('price_usd', $place->price_usd) }}" class="form-control" placeholder="Price in USD (hotels)">
    <button class="btn btn-primary">Save</button>
</form>
@endsection
