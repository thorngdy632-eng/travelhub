@extends('layouts.travel')
@section('content')
@if ($exchange)
<form class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="number" step="any" min="0" name="amount" value="{{ $amount }}" class="form-control" placeholder="{{ __('Amount') }}" aria-label="{{ __('Amount') }}">
    </div>
    @foreach (['from' => $from, 'to' => $to] as $field => $selected)
        <div class="col-md-3">
            <select name="{{ $field }}" class="form-select" aria-label="{{ __($field === 'from' ? 'From' : 'To') }}">
                @foreach (config('travel.currencies') as $c)
                    <option @selected($c === $selected)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('Convert') }}</button></div>
</form>
<p class="h4">{{ number_format($amount, 2) }} {{ $from }} = {{ number_format($result, 2) }} {{ $to }}</p>
<table class="table bg-white">
    <thead><tr><th>{{ __('Currency') }}</th><th>{{ __('Per 1 USD') }}</th></tr></thead>
    <tbody>
        @foreach ($exchange['rates'] as $code => $rate)
            <tr><td>{{ $code }}</td><td>{{ number_format($rate, 4) }}</td></tr>
        @endforeach
    </tbody>
</table>
<small>{{ __('Last updated :time (Cambodia time).', ['time' => \Carbon\Carbon::createFromTimestamp($exchange['updated'], 'Asia/Phnom_Penh')->format('d M Y H:i')]) }} <a href="https://www.exchangerate-api.com">{{ __('Rates By Exchange Rate API') }}</a></small>
@else
<div class="alert alert-warning">{{ __('Exchange rates are unavailable right now. Try again shortly.') }}</div>
@endif
@endsection
