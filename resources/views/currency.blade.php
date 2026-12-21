@extends('layouts.travel')
@section('content')
@if ($exchange)
<form class="row g-2 mb-3">
    <div class="col-md-4"><input type="number" step="any" min="0" name="amount" value="{{ $amount }}" class="form-control" aria-label="Amount"></div>
    @foreach (['from' => $from, 'to' => $to] as $field => $selected)
        <div class="col-md-3"><select name="{{ $field }}" class="form-select" aria-label="{{ $field }}">
            @foreach (config('travel.currencies') as $c) <option @selected($c === $selected)>{{ $c }}</option> @endforeach
        </select></div>
    @endforeach
    <div class="col-md-2"><button class="btn btn-primary w-100">Convert</button></div>
</form>
<p class="h4">{{ number_format($amount, 2) }} {{ $from }} = {{ number_format($result, 2) }} {{ $to }}</p>
<table class="table bg-white">
    <tr><th>Currency</th><th>Per 1 USD</th></tr>
    @foreach ($exchange['rates'] as $code => $rate) <tr><td>{{ $code }}</td><td>{{ number_format($rate, 4) }}</td></tr> @endforeach
</table>
<small>Last updated {{ \Carbon\Carbon::createFromTimestamp($exchange['updated'], 'Asia/Phnom_Penh')->format('d M Y H:i') }} (Cambodia time). <a href="https://www.exchangerate-api.com">Rates By Exchange Rate API</a></small>
@else
<div class="alert alert-warning">Exchange rates are unavailable right now. Try again shortly.</div>
@endif
@endsection
