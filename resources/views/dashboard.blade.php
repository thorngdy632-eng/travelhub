@extends('layouts.travelhub')

@section('content')
<div class="board p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-speedometer2 me-2 text-primary" aria-hidden="true"></i>{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
            <p class="text-muted mb-0">{{ __('TravelHub Cambodia: fuel price tracker for all 25 provinces.') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ auth()->user()->role === 'admin' ? 'text-bg-primary' : 'text-bg-success' }} fs-6"><i class="bi bi-person-badge me-1" aria-hidden="true"></i>{{ __(ucfirst(auth()->user()->role)) }}</span>
            @can('create', App\Models\FuelPrice::class)
                <a class="btn btn-primary" href="{{ route('fuel.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('Add fuel price') }}</a>
            @endcan
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6 col-lg-4">
        <div class="board h-100 p-4 d-flex flex-column">
            <div class="fs-2 text-primary mb-2"><i class="bi bi-fuel-pump-fill" aria-hidden="true"></i></div>
            <h2 class="h5">{{ __('Fuel prices') }}</h2>
            <p class="text-muted flex-grow-1">{{ __('Check the latest fuel prices, weekly and monthly trends, and price history by province.') }}</p>
            <a class="btn btn-primary" href="{{ route('fuel.index') }}"><i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>{{ __('View fuel prices') }}</a>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="board h-100 p-4 d-flex flex-column">
            <div class="fs-2 text-success mb-2"><i class="bi bi-person-gear" aria-hidden="true"></i></div>
            <h2 class="h5">{{ __('Your profile') }}</h2>
            <p class="text-muted flex-grow-1">{{ __('Update your name, email address and password, or manage your account.') }}</p>
            <a class="btn btn-outline-primary" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle me-1" aria-hidden="true"></i>{{ __('Edit profile') }}</a>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="board h-100 p-4 d-flex flex-column">
            <div class="fs-2 text-warning mb-2"><i class="bi bi-info-circle" aria-hidden="true"></i></div>
            <h2 class="h5">{{ __('How it works') }}</h2>
            <p class="text-muted flex-grow-1">{{ __('Prices are shown in Cambodian riel (៛) per litre. Only administrators can add, edit or delete fuel prices.') }}</p>
            <a class="btn btn-outline-primary" href="{{ route('fuel.index') }}"><i class="bi bi-search me-1" aria-hidden="true"></i>{{ __('Browse prices') }}</a>
        </div>
    </div>
</div>
@endsection
