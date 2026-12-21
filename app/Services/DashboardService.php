<?php
namespace App\Services;

class DashboardService
{
    public function __construct(private WeatherService $weather, private ExchangeRateService $rates, private FuelService $fuel) {}

    public function data(): array
    {
        return [
            'weather' => $this->weather->current(config('travel.city')),
            'exchange' => $this->rates->latest(),
            'fuel' => $this->fuel->cards(config('travel.city')),
        ];
    }
}
