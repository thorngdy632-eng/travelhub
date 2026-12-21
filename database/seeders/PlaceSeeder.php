<?php
namespace Database\Seeders;

use App\Models\Place;
use Illuminate\Database\Seeder;

class PlaceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['attraction', 'Angkor Wat', 'Siem Reap', null],
            ['attraction', 'Royal Palace', 'Phnom Penh', null],
            ['attraction', 'Bokor National Park', 'Kampot', null],
            ['emergency', 'Police', 'Phnom Penh', '117'],
            ['emergency', 'Fire', 'Phnom Penh', '118'],
            ['emergency', 'Ambulance', 'Phnom Penh', '119'],
        ] as [$type, $name, $province, $phone]) {
            Place::firstOrCreate(compact('type', 'name', 'province'), compact('phone'));
        }
    }
}
