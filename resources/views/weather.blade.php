@extends('layouts.travel')
@section('content')
<form class="input-group mb-3"><input name="city" value="{{ $city }}" class="form-control" aria-label="City"><button class="btn btn-primary">Search city</button></form>
@if ($weather)
<div class="card card-body text-center mx-auto" style="max-width:24rem">
    <h1 class="h4">{{ $weather['city'] }}</h1>
    <img class="mx-auto" width="100" src="https://openweathermap.org/img/wn/{{ $weather['icon'] }}@2x.png" alt="">
    <div class="display-5">{{ $weather['temp'] }}°C</div>
    <p>{{ $weather['description'] }}</p>
    <p class="mb-0">Humidity {{ $weather['humidity'] }}%, wind {{ $weather['wind'] }} m/s</p>
</div>
@else
<div class="alert alert-warning">No weather for “{{ $city }}”. Check the spelling or try again shortly.</div>
@endif
@endsection
