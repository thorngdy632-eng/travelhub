<?php
namespace App\Services;

use App\Enums\FuelType;
use App\Models\FuelPrice;

class FuelService
{
    /** Latest price, change, and 30-day high, low and average per fuel type. */
    public function cards(string $province): array
    {
        return collect(FuelType::cases())->map(function (FuelType $type) use ($province) {
            $query = FuelPrice::where('province', $province)->where('fuel_type', $type)->whereDate('record_date', '<=', today());
            [$now, $before] = (clone $query)->latest('record_date')->take(2)->get()->pad(2, null)->all();
            $month = $query->whereDate('record_date', '>', today()->subDays(30))->pluck('price');

            return [
                'label' => $type->label(),
                'price' => $now?->price,
                'date' => $now?->record_date,
                'change' => $now && $before ? $now->price - $before->price : null,
                'high' => $month->max(), 'low' => $month->min(), 'avg' => round($month->avg() ?? 0),
            ];
        })->all();
    }

    /** Average price per day, week, month or year for Chart.js. */
    public function trend(string $province, string $period): array
    {
        [$format, $from] = match ($period) {
            'weekly' => ['o-\WW', today()->subWeeks(11)->startOfWeek()],
            'monthly' => ['Y-m', today()->startOfMonth()->subMonths(11)],
            'yearly' => ['Y', today()->startOfYear()->subYears(4)],
            default => ['Y-m-d', today()->subDays(13)],
        };
        $groups = FuelPrice::where('province', $province)->whereDate('record_date', '>=', $from)
            ->orderBy('record_date')->get()->groupBy(fn ($r) => $r->record_date->format($format));

        return [
            'labels' => $groups->keys()->map(fn ($k) => (string) $k)->all(),
            'datasets' => collect(FuelType::cases())->map(fn ($type) => [
                'label' => $type->label(),
                'data' => $groups->values()->map(function ($rows) use ($type) {
                    $avg = $rows->where('fuel_type', $type)->avg('price');
                    return $avg === null ? null : round($avg);
                })->all(),
                'spanGaps' => true,
            ])->all(),
        ];
    }
}
