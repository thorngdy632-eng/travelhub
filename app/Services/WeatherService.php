<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    /** Null when the city is unknown or the API fails. Only successes are cached. */
    public function current(string $city): ?array
    {
        $key = 'weather:'.md5(mb_strtolower($city));
        if ($cached = Cache::get($key)) return $cached;

        try {
            $res = Http::timeout(5)->get('https://api.openweathermap.org/data/2.5/weather',
                ['q' => $city, 'units' => 'metric', 'appid' => config('travel.weather_key')]);
        } catch (\Throwable $e) {
            report('Weather request failed'); // the raw error would include the API key
            return null;
        }
        if (! $res->successful()) return null;

        $data = [
            'city' => $res->json('name'),
            'temp' => round($res->json('main.temp')),
            'humidity' => $res->json('main.humidity'),
            'wind' => $res->json('wind.speed'),
            'icon' => $res->json('weather.0.icon'),
            'description' => ucfirst($res->json('weather.0.description')),
        ];
        Cache::put($key, $data, now()->addMinutes(10));

        return $data;
    }
}
