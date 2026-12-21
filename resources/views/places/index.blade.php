@extends('layouts.travel')
@section('content')
<form class="row g-2 mb-3">
    <div class="col-md-3">
        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search destination') }}" aria-label="{{ __('Search destination') }}">
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select" aria-label="{{ __('Type') }}">
            <option value="">{{ __('All types') }}</option>
            @foreach (\App\Models\Place::TYPES as $key => $label)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ \App\Models\Place::typeLabel($key) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="province" class="form-select" aria-label="{{ __('Province') }}">
            <option value="">{{ __('All provinces') }}</option>
            @foreach (config('travel.provinces') as $p)
                <option @selected(request('province') === $p)>{{ $p }}</option>
            @endforeach
        </select>
    </div>
    <label class="col-md-2 align-self-center">
        <input type="checkbox" name="favorites" value="1" @checked(request('favorites'))> {{ __('Favorites only') }}
    </label>
    <div class="col-md-1"><button class="btn btn-primary w-100">{{ __('Search') }}</button></div>
</form>
@can('create', \App\Models\Place::class)
    <a class="btn btn-success mb-3" href="{{ route('places.create') }}">{{ __('Add place') }}</a>
@endcan
<div class="row g-3">
    @forelse ($places as $place)
    <div class="col-md-4">
        <div class="card card-body h-100">
            <h2 class="h5">{{ $place->name }}</h2>
            <small class="text-muted">{{ \App\Models\Place::typeLabel($place->type) }}, {{ $place->province }}</small>
            <p>{{ $place->description }}</p>
            @if ($place->phone)
                <a href="tel:{{ $place->phone }}">{{ $place->phone }}</a>
            @endif
            @if ($place->price_usd !== null)
                <div>{{ __('From $:price', ['price' => number_format((float) $place->price_usd, 2)]) }}</div>
            @endif
            <div class="d-flex flex-wrap gap-2 mt-auto pt-2">
                <form method="POST" action="{{ route('places.favorite', $place) }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-success">{{ $place->is_favorite ? __('Saved') : __('Save') }}</button>
                </form>
                @can('update', $place)
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('places.edit', $place) }}">{{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('places.destroy', $place) }}" onsubmit='return confirm(@js(__('Delete this place?')))'>
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
    @empty
    <p>{{ __('No places match your search.') }}</p>
    @endforelse
</div>
<div class="mt-3">{{ $places->links('pagination::bootstrap-5') }}</div>
@endsection
