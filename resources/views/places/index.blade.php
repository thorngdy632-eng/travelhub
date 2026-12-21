@extends('layouts.travel')
@section('content')
<form class="row g-2 mb-3">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search destination"></div>
    <div class="col-md-3"><select name="type" class="form-select"><option value="">All types</option>
        @foreach (\App\Models\Place::TYPES as $key => $label) <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option> @endforeach
    </select></div>
    <div class="col-md-3"><select name="province" class="form-select"><option value="">All provinces</option>
        @foreach (config('travel.provinces') as $p) <option @selected(request('province') === $p)>{{ $p }}</option> @endforeach
    </select></div>
    <label class="col-md-2 align-self-center"><input type="checkbox" name="favorites" value="1" @checked(request('favorites'))> Favorites only</label>
    <div class="col-md-1"><button class="btn btn-primary w-100">Search</button></div>
</form>
@can('create', \App\Models\Place::class) <a class="btn btn-success mb-3" href="{{ route('places.create') }}">Add place</a> @endcan
<div class="row g-3">
    @forelse ($places as $place)
    <div class="col-md-4"><div class="card card-body h-100">
        <h2 class="h5">{{ $place->name }}</h2>
        <small class="text-muted">{{ \App\Models\Place::TYPES[$place->type] }}, {{ $place->province }}</small>
        <p>{{ $place->description }}</p>
        @if ($place->phone) <a href="tel:{{ $place->phone }}">{{ $place->phone }}</a> @endif
        @if ($place->price_usd !== null) <div>From ${{ $place->price_usd }}</div> @endif
        <div class="d-flex gap-2 mt-auto pt-2">
            <form method="POST" action="{{ route('places.favorite', $place) }}">@csrf <button class="btn btn-sm btn-outline-success">{{ $place->is_favorite ? '★ Saved' : '☆ Save' }}</button></form>
            @can('update', $place)
                <a class="btn btn-sm btn-outline-primary" href="{{ route('places.edit', $place) }}">Edit</a>
                <form method="POST" action="{{ route('places.destroy', $place) }}" onsubmit="return confirm('Delete this place?')">@csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Delete</button></form>
            @endcan
        </div>
    </div></div>
    @empty
    <p>No places match your search.</p>
    @endforelse
</div>
<div class="mt-3">{{ $places->links('pagination::bootstrap-5') }}</div>
@endsection
