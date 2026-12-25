@extends('layouts.travel')
@section('content')
<div class="th-weather-shell">
    <div class="th-page-head">
        <div>
            <span class="th-eyebrow"><i class="bi bi-cloud-sun" aria-hidden="true"></i>{{ __('Weather') }}</span>
            <h1 class="th-page-title">{{ __('Weather in :city', ['city' => $city]) }}</h1>
            <p class="th-page-sub">{{ __('See current weather conditions before you travel.') }}</p>
        </div>
    </div>

    <form class="glass-card th-card th-weather-search">
        @php
            $knownCity = collect(array_keys($places))->contains(fn ($place) => strcasecmp($place, $city) === 0);
        @endphp
        <input type="hidden" name="from" value="{{ $from }}">
        <input type="hidden" name="to" value="{{ $to }}">
        <div class="th-input-icon">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>
            <select id="weather-city" name="city" class="glass-input th-input" aria-label="{{ __('City') }}">
                @foreach ($places as $label => $lookup)
                    <option value="{{ $label }}" @selected(strcasecmp($label, $city) === 0)>{{ __($label) }}</option>
                @endforeach
                @unless ($knownCity)
                    <option value="{{ $city }}" selected>{{ $city }}</option>
                @endunless
            </select>
        </div>
        <noscript>
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary"><i class="bi bi-search" aria-hidden="true"></i>{{ __('Search city') }}</button>
        </noscript>
    </form>

    @if ($weather)
        <div class="glass-card th-card th-weather-card">
            <div class="th-weather-hero">
                <div class="th-weather-icon">
                    <img width="76" height="76" src="https://openweathermap.org/img/wn/{{ $weather['icon'] }}@2x.png" alt="">
                </div>
                <div>
                    <h2 class="th-weather-city">{{ $weather['city'] }}</h2>
                    <p class="th-weather-desc">{{ __($weather['description']) }}</p>
                </div>
                <div class="th-weather-temp">{{ $weather['temp'] }}°C</div>
            </div>
            <div class="th-weather-details single">
                <div class="th-weather-detail">
                    <i class="bi bi-wind" aria-hidden="true"></i>
                    <span>{{ __('Humidity :humidity%, wind :wind m/s', ['humidity' => $weather['humidity'], 'wind' => $weather['wind']]) }}</span>
                </div>
            </div>
            @if (! empty($weather['provider']))
                <p class="th-weather-credit">
                    {{ __('Weather data provided by') }}
                    <a href="{{ $weather['provider_url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $weather['provider'] }}</a>
                </p>
            @endif
        </div>
    @else
        <div class="th-alert th-alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>{{ __('No weather for :city. Check the spelling or try again shortly.', ['city' => $city]) }}</span>
        </div>
    @endif

    <section class="glass-card th-card th-hourly-card" aria-labelledby="hourly-forecast-title">
        <div class="th-hourly-head">
            <div>
                <h2 id="hourly-forecast-title" class="th-card-title"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Hourly forecast') }}</h2>
                <p class="th-section-sub">{{ __('See how temperature, humidity, wind and rain chance change through the day.') }}</p>
            </div>
            <form class="th-hourly-filter" method="GET" action="{{ route('weather') }}">
                <input type="hidden" name="city" value="{{ $city }}">
                <label>
                    <span>{{ __('From') }}</span>
                    <select name="from" class="glass-input th-input" aria-label="{{ __('From') }}">
                        @for ($hour = 0; $hour < 24; $hour++)
                            <option value="{{ $hour }}" @selected($from === $hour)>{{ sprintf('%02d:00', $hour) }}</option>
                        @endfor
                    </select>
                </label>
                <label>
                    <span>{{ __('To') }}</span>
                    <select name="to" class="glass-input th-input" aria-label="{{ __('To') }}">
                        @for ($hour = 0; $hour < 24; $hour++)
                            <option value="{{ $hour }}" @selected($to === $hour)>{{ sprintf('%02d:00', $hour) }}</option>
                        @endfor
                    </select>
                </label>
                <noscript>
                    <button type="submit" class="glass-btn-primary th-btn th-btn-primary">{{ __('Apply') }}</button>
                </noscript>
            </form>
        </div>

        @if ($hourly && ! empty($hourly['hours']))
            @php
                $slots = $hourly['hours'];
                $temps = array_column($slots, 'temp');
                $minTemp = min($temps);
                $maxTemp = max($temps);
                $rainValues = array_filter(array_column($slots, 'rain'), fn ($value) => $value !== null);
                $maxRain = $rainValues !== [] ? max($rainValues) : null;
            @endphp
            <p class="th-hourly-summary">
                {{ sprintf('%02d:00', $from) }}–{{ sprintf('%02d:00', $to) }} &middot;
                {{ __('Temp') }} {{ $minTemp }}–{{ $maxTemp }}°C
                @if ($maxRain !== null)
                    &middot; {{ __('Rain chance') }} {{ $maxRain }}%
                @endif
            </p>
            <div class="th-table-wrap">
                <table class="th-table th-hourly-table">
                    <thead>
                        <tr>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Weather') }}</th>
                            <th>{{ __('Temp') }}</th>
                            <th>{{ __('Feels like') }}</th>
                            <th>{{ __('Humidity') }}</th>
                            <th>{{ __('Wind') }}</th>
                            <th>{{ __('Rain chance') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($slots as $slot)
                            <tr>
                                <td><strong>{{ $slot['time'] }}</strong></td>
                                <td>
                                    <span class="th-hourly-condition">
                                        <span class="th-hourly-icon" aria-hidden="true"><img width="28" height="28" src="https://openweathermap.org/img/wn/{{ $slot['icon'] }}@2x.png" alt=""></span>
                                        {{ __($slot['description']) }}
                                    </span>
                                </td>
                                <td><strong>{{ $slot['temp'] }}°C</strong></td>
                                <td>{{ $slot['feels_like'] }}°C</td>
                                <td>{{ $slot['humidity'] }}%</td>
                                <td>{{ $slot['wind'] }} m/s</td>
                                <td>{{ $slot['rain'] !== null ? $slot['rain'].'%' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (! empty($hourly['provider']))
                <p class="th-weather-credit">
                    {{ __('Weather data provided by') }}
                    <a href="{{ $hourly['provider_url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $hourly['provider'] }}</a>
                </p>
            @endif
        @else
            <div class="th-alert th-alert-warning mb-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <span>{{ __('Hourly forecast is unavailable right now. Try again shortly.') }}</span>
            </div>
        @endif
    </section>
</div>
@endsection
