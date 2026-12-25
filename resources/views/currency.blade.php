@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-currency-exchange" aria-hidden="true"></i>{{ __('Currency') }}</span>
        <h1 class="th-page-title">{{ __('Currency') }}</h1>
        <p class="th-page-sub">{{ __('Convert between US dollars, Cambodian riel and regional currencies.') }}</p>
    </div>
</div>

@if ($exchange)
    <div class="th-currency-grid">
        <div class="glass-card th-card th-converter-card">
            <h2 class="th-card-title mb-3"><i class="bi bi-calculator" aria-hidden="true"></i>{{ __('Convert') }}</h2>
            <form class="th-converter-form">
                <div>
                    <label class="th-label" for="currency-amount">{{ __('Amount') }}</label>
                    <input id="currency-amount" type="number" step="any" min="0" name="amount" value="{{ $amount }}" class="glass-input th-input" placeholder="{{ __('Amount') }}" aria-label="{{ __('Amount') }}">
                </div>
                @foreach (['from' => $from, 'to' => $to] as $field => $selected)
                    <div>
                        <label class="th-label" for="currency-{{ $field }}">{{ __($field === 'from' ? 'From' : 'To') }}</label>
                        <select id="currency-{{ $field }}" name="{{ $field }}" class="glass-input th-input" aria-label="{{ __($field === 'from' ? 'From' : 'To') }}">
                            @foreach (config('travel.currencies') as $c)
                                <option @selected($c === $selected)>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button type="submit" class="glass-btn-primary th-btn th-btn-primary"><i class="bi bi-arrow-repeat" aria-hidden="true"></i>{{ __('Convert') }}</button>
            </form>

            <div class="th-result-box">
                <div class="th-result-label">{{ __('Converted amount') }}</div>
                <p class="th-result-value">{{ number_format($amount, 2) }} {{ $from }} = {{ number_format($result, 2) }} {{ $to }}</p>
            </div>
        </div>

        <div class="glass-card th-card th-rates-card">
            <div class="th-rates-head">
                <h2 class="th-card-title"><i class="bi bi-bank" aria-hidden="true"></i>{{ __('Exchange rates') }}</h2>
                <span class="glass-pill th-badge">USD</span>
            </div>
            <div class="table-responsive">
                <table class="table th-table">
                    <thead>
                        <tr>
                            <th>{{ __('Currency') }}</th>
                            <th class="text-end">{{ __('Per 1 USD') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exchange['rates'] as $code => $rate)
                            <tr>
                                <td><span class="fw-semibold">{{ $code }}</span></td>
                                <td class="text-end">{{ number_format($rate, 4) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <small class="th-updated">
                {{ __('Last updated :time (Cambodia time).', ['time' => \Carbon\Carbon::createFromTimestamp($exchange['updated'], 'Asia/Phnom_Penh')->format('d M Y H:i')]) }}
                <a href="https://www.exchangerate-api.com">{{ __('Rates By Exchange Rate API') }}</a>
            </small>
        </div>
    </div>
@else
    <div class="th-alert th-alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <span>{{ __('Exchange rates are unavailable right now. Try again shortly.') }}</span>
    </div>
@endif
@endsection
