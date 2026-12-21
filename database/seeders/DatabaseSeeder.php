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
        // Demo accounts for local use only
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('admin@123'),
            'role' => 'admin',
        ]);
        User::factory()->create(['name' => 'Traveler', 'email' => 'traveler@travelhub.test', 'password' => Hash::make('password')]);

        $names = 'Banteay Meanchey:បន្ទាយមានជ័យ,Battambang:បាត់ដំបង,Kampong Cham:កំពង់ចាម,Kampong Chhnang:កំពង់ឆ្នាំង,Kampong Speu:កំពង់ស្ពឺ,Kampong Thom:កំពង់ធំ,Kampot:កំពត,Kandal:កណ្ដាល,Kep:កែប,Koh Kong:កោះកុង,Kratie:ក្រចេះ,Mondulkiri:មណ្ឌលគិរី,Oddar Meanchey:ឧត្តរមានជ័យ,Pailin:ប៉ៃលិន,Phnom Penh:ភ្នំពេញ,Preah Sihanouk:ព្រះសីហនុ,Preah Vihear:ព្រះវិហារ,Prey Veng:ព្រៃវែង,Pursat:ពោធិ៍សាត់,Ratanakiri:រតនគិរី,Siem Reap:សៀមរាប,Stung Treng:ស្ទឹងត្រែង,Svay Rieng:ស្វាយរៀង,Takeo:តាកែវ,Tbong Khmum:ត្បូងឃ្មុំ';

        // Sample prices, not real market data
        $base = ['regular' => 4100, 'premium' => 4500, 'diesel' => 4000, 'lpg' => 2400];

        foreach (explode(',', $names) as $pair) {
            [$name, $km] = explode(':', $pair);
            $province = Province::create(['name' => $name, 'name_km' => $km]);
            foreach (FuelType::cases() as $type) {
                $price = $base[$type->value];
                for ($i = 29; $i >= 0; $i--) {
                    $price += rand(-2, 2) * 25;
                    FuelPrice::create(['province_id' => $province->id, 'fuel_type' => $type, 'price' => $price, 'price_date' => today()->subDays($i)]);
                }
            }
        }
    }
}
