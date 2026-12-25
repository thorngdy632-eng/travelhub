<?php

namespace Database\Seeders;

use App\Enums\FuelType;
use App\Models\FuelPrice;
use App\Models\Province;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts for local/demo use. Override passwords with
        // DEMO_ADMIN_PASSWORD / DEMO_TRAVELER_PASSWORD before seeding in production.
        if (! User::where('email', 'admin@gmail.com')->exists()) {
            User::factory()->create([
                'name' => 'Admin',
                'email' => 'admin@gmail.com',
                'password' => Hash::make(config('travel.demo_admin_password')),
                'role' => 'admin',
            ]);
        }
        if (! User::where('email', 'traveler@travelhub.test')->exists()) {
            User::factory()->create([
                'name' => 'Traveler',
                'email' => 'traveler@travelhub.test',
                'password' => Hash::make(config('travel.demo_traveler_password')),
                'role' => User::ROLE_TRAVELER,
            ]);
        }
        if (! User::where('email', 'local@travelhub.test')->exists()) {
            User::factory()->create([
                'name' => 'Local Guide',
                'email' => 'local@travelhub.test',
                'password' => Hash::make(config('travel.demo_local_password')),
                'role' => User::ROLE_LOCAL,
            ]);
        }

        $names = 'Banteay Meanchey:បន្ទាយមានជ័យ,Battambang:បាត់ដំបង,Kampong Cham:កំពង់ចាម,Kampong Chhnang:កំពង់ឆ្នាំង,Kampong Speu:កំពង់ស្ពឺ,Kampong Thom:កំពង់ធំ,Kampot:កំពត,Kandal:កណ្ដាល,Kep:កែប,Koh Kong:កោះកុង,Kratie:ក្រចេះ,Mondulkiri:មណ្ឌលគិរី,Oddar Meanchey:ឧត្តរមានជ័យ,Pailin:ប៉ៃលិន,Phnom Penh:ភ្នំពេញ,Preah Sihanouk:ព្រះសីហនុ,Preah Vihear:ព្រះវិហារ,Prey Veng:ព្រៃវែង,Pursat:ពោធិ៍សាត់,Ratanakiri:រតនគិរី,Siem Reap:សៀមរាប,Stung Treng:ស្ទឹងត្រែង,Svay Rieng:ស្វាយរៀង,Takeo:តាកែវ,Tbong Khmum:ត្បូងឃ្មុំ';

        // Sample prices, not real market data
        $base = ['regular' => 4100, 'premium' => 4500, 'diesel' => 4000, 'lpg' => 2400];
        $rows = [];

        foreach (explode(',', $names) as $pair) {
            [$name, $km] = explode(':', $pair);
            Province::updateOrCreate(['name' => $name], ['name_km' => $km]);

            foreach (FuelType::cases() as $type) {
                $price = $base[$type->value];
                for ($i = 29; $i >= 0; $i--) {
                    $price += rand(-2, 2) * 25;
                    $rows[] = [
                        'province' => $name,
                        'fuel_type' => $type->value,
                        'price' => $price,
                        'record_date' => today()->subDays($i)->toDateString(),
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            FuelPrice::insertOrIgnore($chunk);
        }

        $this->call(PlaceSeeder::class);
    }
}
