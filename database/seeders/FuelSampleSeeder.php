<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Optional demo data. These are made-up prices, not market data. */
class FuelSampleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('travel.provinces') as $province) {
            $rows = [];
            foreach (['regular' => 4100, 'premium' => 4500, 'diesel' => 4000, 'lpg' => 2400] as $type => $price) {
                for ($i = 400; $i >= 0; $i--) {
                    $price = max(1000, $price + rand(-1, 1) * 25);
                    $rows[] = ['province' => $province, 'fuel_type' => $type, 'price' => $price, 'record_date' => today()->subDays($i)->toDateString()];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) DB::table('fuel_prices')->insertOrIgnore($chunk);
        }
    }
}
