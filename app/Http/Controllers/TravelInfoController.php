<?php
namespace App\Http\Controllers;

use App\Services\ExchangeRateService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class TravelInfoController extends Controller
{
    public function weather(Request $request, WeatherService $service)
    {
        $city = $request->validate(['city' => ['nullable', 'string', 'max:80']])['city'] ?? config('travel.city');

        return view('weather', ['city' => $city, 'weather' => $service->current($city)]);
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
