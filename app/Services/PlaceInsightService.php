<?php

namespace App\Services;

use App\Enums\FuelType;
use App\Models\FuelPrice;
use App\Models\Place;
use App\Models\User;

class PlaceInsightService
{
    public const VEHICLE_MOTORBIKE = 'motorbike';

    public const VEHICLE_CAR = 'car';

    public function __construct(private WeatherService $weather) {}

    public static function fuelRate(string $vehicle): float
    {
        $rates = config('travel.vehicle_fuel_rates', []);
        $fallback = $vehicle === self::VEHICLE_CAR ? 6.5 : 2.5;

        return (float) ($rates[$vehicle] ?? $fallback);
    }

    /**
     * Distance, one-way fuel estimates (motorbike and car) and destination weather for each place.
     *
     * @param  iterable<int, Place>  $places
     * @return array<int, array{distance_km: ?float, fuel_price: ?int, fuel: array<string, array{litres: ?float, cost: ?int, rate: float}>, weather: ?array}>
     */
    public function forPlaces(iterable $places, ?User $user): array
    {
        $places = collect($places);
        $provinces = $places->pluck('province')->filter()->unique()->values();
        $weatherByProvince = [];
        $fuelByProvince = [];

        foreach ($provinces as $province) {
            $weatherByProvince[$province] = $this->weather->current((string) $province);
            $price = FuelPrice::query()
                ->where('province', $province)
                ->where('fuel_type', FuelType::Regular->value)
                ->whereDate('record_date', '<=', today())
                ->orderByDesc('record_date')
                ->value('price');
            $fuelByProvince[$province] = $price !== null ? (int) $price : null;
        }

        $rates = [
            self::VEHICLE_MOTORBIKE => self::fuelRate(self::VEHICLE_MOTORBIKE),
            self::VEHICLE_CAR => self::fuelRate(self::VEHICLE_CAR),
        ];
        $insights = [];

        foreach ($places as $place) {
            $coords = $place->coordinates();
            $distance = null;

            if ($user && $user->hasLocation() && $coords) {
                $distance = $this->distanceKm(
                    (float) $user->latitude,
                    (float) $user->longitude,
                    (float) $coords['lat'],
                    (float) $coords['lng']
                );
            }

            $price = $fuelByProvince[$place->province] ?? null;
            $fuel = [];

            foreach ($rates as $vehicle => $rate) {
                $litres = $distance !== null ? round($distance * $rate / 100, 2) : null;
                $cost = ($litres !== null && $price !== null) ? (int) round($litres * $price) : null;

                $fuel[$vehicle] = [
                    'litres' => $litres,
                    'cost' => $cost,
                    'rate' => $rate,
                ];
            }

            $insights[$place->id] = [
                'distance_km' => $distance !== null ? round($distance, 1) : null,
                'fuel_price' => $price,
                'fuel' => $fuel,
                'weather' => $weatherByProvince[$place->province] ?? null,
            ];
        }

        return $insights;
    }

    public function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
