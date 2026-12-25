<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    private const FAILURE_TTL_MINUTES = 2;

    private const CACHE_TTL_MINUTES = 10;

    private const HOURLY_CACHE_MINUTES = 20;

    /** Null when the city is unknown or every provider fails. Results and brief failures are cached. */
    public function current(string $city): ?array
    {
        $city = $this->resolveCityName($city);
        if ($city === '') {
            return null;
        }

        $key = 'weather:'.md5(mb_strtolower($city));
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return ($cached['unavailable'] ?? false) ? null : $cached;
        }

        $query = $this->lookupForCity($city);
        $apiKey = trim((string) config('travel.weather_key'));
        $allowFallback = $apiKey === '';

        if ($apiKey !== '') {
            [$weather, $allowFallback] = $this->fromOpenWeather($query, $apiKey, $city);

            if ($weather !== null) {
                Cache::put($key, $weather, now()->addMinutes(self::CACHE_TTL_MINUTES));

                return $weather;
            }
        }

        // Open-Meteo is a free, keyless fallback when OpenWeather is not
        // configured yet or its key is still awaiting activation (401).
        if ($allowFallback) {
            $weather = $this->fromOpenMeteo($query, $city);

            if ($weather !== null) {
                Cache::put($key, $weather, now()->addMinutes(self::CACHE_TTL_MINUTES));

                return $weather;
            }
        }

        $this->cacheFailure($key);

        return null;
    }

    /** Hour-by-hour forecast for today (Cambodia local time) between two hours. */
    public function hourly(string $city, int $from, int $to): ?array
    {
        $city = $this->resolveCityName($city);
        if ($city === '') {
            return null;
        }

        $from = max(0, min(23, $from));
        $to = max(0, min(23, $to));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $key = 'weather:hourly:'.md5(mb_strtolower($city));
        $forecast = Cache::get($key);

        if (is_array($forecast)) {
            if ($forecast['unavailable'] ?? false) {
                return null;
            }
        } else {
            $forecast = $this->fetchHourly($this->lookupForCity($city));

            if ($forecast === null) {
                Cache::put($key, ['unavailable' => true], now()->addMinutes(self::FAILURE_TTL_MINUTES));

                return null;
            }

            Cache::put($key, $forecast, now()->addMinutes(self::HOURLY_CACHE_MINUTES));
        }

        $hours = array_values(array_filter(
            $forecast['hours'] ?? [],
            fn (array $slot) => $slot['hour'] >= $from && $slot['hour'] <= $to
        ));

        if ($hours === []) {
            return null;
        }

        return [
            'city' => $city,
            'date' => $forecast['date'] ?? null,
            'from' => $from,
            'to' => $to,
            'hours' => $hours,
            'provider' => 'Open-Meteo',
            'provider_url' => 'https://open-meteo.com/',
        ];
    }

    /** Normalize a known Cambodian province/city label or alias to its dropdown label. */
    public function resolveCityName(string $city): string
    {
        $city = trim($city);

        foreach ((array) config('travel.weather_places', []) as $label => $lookup) {
            if (strcasecmp($label, $city) === 0 || strcasecmp($lookup, $city) === 0) {
                return $label;
            }
        }

        return $city;
    }

    private function lookupForCity(string $city): string
    {
        foreach ((array) config('travel.weather_places', []) as $label => $lookup) {
            if (strcasecmp($label, $city) === 0) {
                return $lookup;
            }
        }

        return $city;
    }

    /** @return array{0: ?array, 1: bool} Weather data and whether Open-Meteo fallback is allowed. */
    private function fromOpenWeather(string $city, string $apiKey, string $displayCity): array
    {
        try {
            $res = Http::timeout(5)->get('https://api.openweathermap.org/data/2.5/weather',
                ['q' => $city, 'units' => 'metric', 'appid' => $apiKey]);
        } catch (\Throwable $e) {
            report('Weather request failed'); // the raw error would include the API key

            return [null, false];
        }

        if ($res->status() === 401) {
            return [null, true];
        }

        if (! $res->successful()) {
            return [null, false];
        }

        return [[
            'city' => $displayCity,
            'temp' => round((float) $res->json('main.temp')),
            'humidity' => $res->json('main.humidity'),
            'wind' => $res->json('wind.speed'),
            'icon' => $res->json('weather.0.icon'),
            'description' => ucfirst((string) $res->json('weather.0.description')),
            'provider' => 'OpenWeather',
            'provider_url' => 'https://openweathermap.org/',
        ], false];
    }

    private function fromOpenMeteo(string $lookup, string $displayCity): ?array
    {
        $place = $this->geocode($lookup);
        if ($place === null) {
            return null;
        }

        try {
            $res = Http::timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $place['latitude'],
                'longitude' => $place['longitude'],
                'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m,is_day',
                'wind_speed_unit' => 'ms',
                'timezone' => 'auto',
            ]);
        } catch (\Throwable $e) {
            report('Weather fallback request failed');

            return null;
        }

        if (! $res->successful()) {
            return null;
        }

        $temp = $res->json('current.temperature_2m');
        $humidity = $res->json('current.relative_humidity_2m');
        $wind = $res->json('current.wind_speed_10m');
        $code = $res->json('current.weather_code');
        if ($temp === null || $humidity === null || $wind === null || $code === null) {
            return null;
        }

        [$description, $icon] = $this->describeWmoCode((int) $code, (int) ($res->json('current.is_day') ?? 1));

        return [
            'city' => $displayCity,
            'temp' => round((float) $temp),
            'humidity' => (int) round((float) $humidity),
            'wind' => round((float) $wind, 1),
            'icon' => $icon,
            'description' => $description,
            'provider' => 'Open-Meteo',
            'provider_url' => 'https://open-meteo.com/',
        ];
    }

    private function geocode(string $lookup): ?array
    {
        $search = preg_replace('/,\s*[A-Za-z]{2}$/', '', $lookup) ?? $lookup;

        try {
            $geo = Http::timeout(5)->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $search,
                'count' => 5,
                'language' => 'en',
                'format' => 'json',
            ]);
        } catch (\Throwable $e) {
            report('Weather fallback geocoding failed');

            return null;
        }

        if (! $geo->successful()) {
            return null;
        }

        $places = $geo->json('results');
        if (! is_array($places) || $places === []) {
            return null;
        }

        // Prefer a Cambodian match when the city name exists in several countries.
        $place = collect($places)->firstWhere('country_code', 'KH') ?? $places[0];
        if (($place['latitude'] ?? null) === null || ($place['longitude'] ?? null) === null) {
            return null;
        }

        return $place;
    }

    private function fetchHourly(string $lookup): ?array
    {
        $place = $this->geocode($lookup);
        if ($place === null) {
            return null;
        }

        try {
            $res = Http::timeout(8)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $place['latitude'],
                'longitude' => $place['longitude'],
                'hourly' => 'temperature_2m,apparent_temperature,relative_humidity_2m,precipitation_probability,wind_speed_10m,weather_code,is_day',
                'wind_speed_unit' => 'ms',
                'timezone' => 'auto',
                'forecast_days' => 2,
            ]);
        } catch (\Throwable $e) {
            report('Hourly weather request failed');

            return null;
        }

        if (! $res->successful()) {
            return null;
        }

        $times = $res->json('hourly.time');
        $temps = $res->json('hourly.temperature_2m');
        $feels = $res->json('hourly.apparent_temperature') ?: [];
        $humidity = $res->json('hourly.relative_humidity_2m') ?: [];
        $rain = $res->json('hourly.precipitation_probability') ?: [];
        $wind = $res->json('hourly.wind_speed_10m') ?: [];
        $codes = $res->json('hourly.weather_code') ?: [];
        $isDay = $res->json('hourly.is_day') ?: [];

        if (! is_array($times) || ! is_array($temps) || $times === []) {
            return null;
        }

        $timezone = (string) ($res->json('timezone') ?: config('app.timezone', 'UTC'));
        $today = CarbonImmutable::now($timezone)->toDateString();
        $hours = [];

        foreach ($times as $i => $time) {
            if (! is_string($time) || ! str_starts_with($time, $today.'T') || ! isset($temps[$i])) {
                continue;
            }

            $code = (int) ($codes[$i] ?? 3);
            $day = (int) ($isDay[$i] ?? 1);
            [$description, $icon] = $this->describeWmoCode($code, $day);

            $hours[] = [
                'time' => substr($time, 11, 5),
                'hour' => (int) substr($time, 11, 2),
                'temp' => round((float) $temps[$i]),
                'feels_like' => round((float) ($feels[$i] ?? $temps[$i])),
                'humidity' => (int) round((float) ($humidity[$i] ?? 0)),
                'wind' => round((float) ($wind[$i] ?? 0), 1),
                'rain' => is_numeric($rain[$i] ?? null) ? (int) round((float) $rain[$i]) : null,
                'description' => $description,
                'icon' => $icon,
            ];
        }

        if ($hours === []) {
            return null;
        }

        return ['date' => $today, 'timezone' => $timezone, 'hours' => $hours];
    }

    /** @return array{0: string, 1: string} English condition text and OpenWeather-style icon code. */
    private function describeWmoCode(int $code, int $isDay): array
    {
        $suffix = $isDay === 0 ? 'n' : 'd';

        [$description, $iconBase] = match (true) {
            $code === 0 => ['Clear sky', '01'],
            $code === 1 => ['Mainly clear', '02'],
            $code === 2 => ['Partly cloudy', '03'],
            $code === 3 => ['Overcast clouds', '04'],
            in_array($code, [45, 48], true) => ['Fog', '50'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['Drizzle', '09'],
            in_array($code, [61, 80], true) => ['Light rain', '10'],
            $code === 63 => ['Moderate rain', '10'],
            $code === 65 => ['Heavy rain', '10'],
            in_array($code, [66, 67], true) => ['Freezing rain', '10'],
            in_array($code, [71, 73, 75, 77], true) => ['Snow', '13'],
            in_array($code, [81, 82], true) => ['Rain showers', '09'],
            in_array($code, [85, 86], true) => ['Snow showers', '13'],
            in_array($code, [95, 96, 99], true) => ['Thunderstorm', '11'],
            default => ['Partly cloudy', '03'],
        };

        return [$description, $iconBase.$suffix];
    }

    private function cacheFailure(string $key): void
    {
        Cache::put($key, ['unavailable' => true], now()->addMinutes(self::FAILURE_TTL_MINUTES));
    }
}
