<?php
namespace App\Services;

use App\Enums\FuelType;
use App\Models\FuelPrice;
use Carbon\Carbon;

class FuelPriceService
{
    /** Latest price per fuel type and its change from the previous entry. */
    public function summary(int $provinceId, Carbon $until): array
    {
        return collect(FuelType::cases())->map(function (FuelType $type) use ($provinceId, $until) {
            [$now, $before] = FuelPrice::where('province_id', $provinceId)
                ->where('fuel_type', $type)
                ->whereDate('price_date', '<=', $until)
                ->latest('price_date')->take(2)->get()->pad(2, null)->all();

            return [
                'label' => __($type->label()),
                'price' => $now?->price,
                'date' => $now?->price_date,
                'change' => $now && $before ? $now->price - $before->price : null,
            ];
        })->all();
    }

    /** Chart.js data: 7 days is the weekly trend, 30 days the monthly one. */
    public function trend(int $provinceId, Carbon $until, int $days): array
    {
        $dates = collect(range($days - 1, 0))->map(fn ($i) => $until->copy()->subDays($i)->toDateString());
        $rows = FuelPrice::where('province_id', $provinceId)
            ->whereDate('price_date', '>=', $dates->first())
            ->whereDate('price_date', '<=', $until)
            ->get()
            ->keyBy(fn ($r) => $r->fuel_type->value.'|'.$r->price_date->toDateString());

        return [
            'labels' => $dates->all(),
            'datasets' => collect(FuelType::cases())->map(fn ($type) => [
                'label' => __($type->label()),
                'data' => $dates->map(fn ($d) => $rows->get($type->value.'|'.$d)?->price)->all(),
                'spanGaps' => true,
            ])->all(),
        ];
    }
}
