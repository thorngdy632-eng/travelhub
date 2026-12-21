@inject('dashboard', 'App\Services\DashboardService')
@php($d = $dashboard->data())
<div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));max-width:80rem;margin:0 auto 1rem;padding:0 1rem;color:#123">
    <div style="background:#fff;padding:1rem;border-top:4px solid #0b4f8a">
        <a href="{{ route('weather') }}"><strong>Weather in {{ config('travel.city') }}</strong></a>
        @if ($w = $d['weather'])
            <div><img width="60" src="https://openweathermap.org/img/wn/{{ $w['icon'] }}.png" alt="">{{ $w['temp'] }}°C, {{ $w['description'] }}</div>
            <div>Humidity {{ $w['humidity'] }}%, wind {{ $w['wind'] }} m/s</div>
        @else <div>Weather unavailable.</div> @endif
    </div>
    <div style="background:#fff;padding:1rem;border-top:4px solid #17936b">
        <a href="{{ route('currency') }}"><strong>1 USD equals</strong></a>
        @if ($x = $d['exchange'])
            @foreach ($x['rates'] as $code => $rate) @if ($code !== 'USD') <div>{{ number_format($rate, 2) }} {{ $code }}</div> @endif @endforeach
            <small>Updated {{ \Carbon\Carbon::createFromTimestamp($x['updated'])->diffForHumans() }}. <a href="https://www.exchangerate-api.com">Rates By Exchange Rate API</a></small>
        @else <div>Rates unavailable.</div> @endif
    </div>
    <div style="background:#fff;padding:1rem;border-top:4px solid #d9822b">
        <a href="{{ route('fuel.index') }}"><strong>Latest fuel prices (riel/L)</strong></a>
        @foreach ($d['fuel'] as $f)
            <div>{{ $f['label'] }}: {{ $f['price'] ? number_format($f['price']) : 'No data' }}
                @if ($f['change']) <span style="color:{{ $f['change'] > 0 ? '#b00' : '#176b3a' }}">{{ $f['change'] > 0 ? '▲' : '▼' }} {{ number_format(abs($f['change'])) }}</span> @endif
                @if ($f['high']) <br><small>High {{ number_format($f['high']) }}, low {{ number_format($f['low']) }}, avg {{ number_format($f['avg']) }} (30 days)</small> @endif
            </div>
        @endforeach
    </div>
</div>
