<?php

namespace App\Http\Controllers;

use App\Services\ExchangeRateService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class TravelInfoController extends Controller
{
    public function weather(Request $request, WeatherService $service)
    {
        $input = $request->validate([
            'city' => ['nullable', 'string', 'max:80'],
            'from' => ['nullable', 'integer', 'min:0', 'max:23'],
            'to' => ['nullable', 'integer', 'min:0', 'max:23'],
        ]);

        $city = $service->resolveCityName($input['city'] ?? config('travel.city'));
        $from = (int) ($input['from'] ?? 6);
        $to = (int) ($input['to'] ?? 22);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return view('weather', [
            'city' => $city,
            'from' => $from,
            'to' => $to,
            'places' => config('travel.weather_places', []),
            'weather' => $service->current($city),
            'hourly' => $service->hourly($city, $from, $to),
        ]);
    }

    public function currency(Request $request, ExchangeRateService $service)
    {
        $in = 'in:'.implode(',', config('travel.currencies'));
        $input = $request->validate(['amount' => ['nullable', 'numeric', 'min:0', 'max:1000000000'], 'from' => ['nullable', $in], 'to' => ['nullable', $in]]);
        $input += ['amount' => 1, 'from' => 'USD', 'to' => 'KHR'];
        $exchange = $service->latest();

        return view('currency', $input + [
            'exchange' => $exchange,
            'result' => $exchange ? $service->convert((float) $input['amount'], $input['from'], $input['to'], $exchange['rates']) : null,
        ]);
    }
}
