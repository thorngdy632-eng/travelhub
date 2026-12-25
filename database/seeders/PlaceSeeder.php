<?php

namespace Database\Seeders;

use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlaceSeeder extends Seeder
{
    public function run(): void
    {
        $local = User::where('role', User::ROLE_LOCAL)->orderBy('id')->first();

        $places = [
            [
                'type' => 'attraction',
                'name' => 'Angkor Wat',
                'province' => 'Siem Reap',
                'address' => 'Angkor Wat, Krong Siem Reap, Siem Reap',
                'description' => "The world's largest religious monument, famous for its towering lotus-shaped temples and spectacular sunrise reflections.",
                'image' => 'images/places/angkor-wat.jpg',
                'latitude' => 13.4125,
                'longitude' => 103.8670,
            ],
            [
                'type' => 'attraction',
                'name' => 'Bayon Temple',
                'province' => 'Siem Reap',
                'address' => 'Bayon Temple, Angkor Thom, Siem Reap',
                'description' => 'The centerpiece of Angkor Thom, known for its many serene stone faces carved into the temple towers.',
                'image' => 'images/places/bayon-temple.jpg',
                'latitude' => 13.4414,
                'longitude' => 103.8589,
            ],
            [
                'type' => 'attraction',
                'name' => 'Ta Prohm',
                'province' => 'Siem Reap',
                'address' => 'Ta Prohm, Angkor Archaeological Park, Siem Reap',
                'description' => 'A jungle temple where ancient stone ruins are embraced by massive tree roots.',
                'image' => 'images/places/ta-prohm.jpg',
                'latitude' => 13.4358,
                'longitude' => 103.8894,
            ],
            [
                'type' => 'attraction',
                'name' => 'Preah Vihear Temple',
                'province' => 'Preah Vihear',
                'address' => 'Preah Vihear Temple, Choam Khsant, Preah Vihear',
                'description' => 'A dramatic cliff-top Khmer temple with sweeping views over the plains of northern Cambodia.',
                'image' => 'images/places/preah-vihear.jpg',
                'latitude' => 13.7797,
                'longitude' => 104.5442,
            ],
            [
                'type' => 'attraction',
                'name' => 'Royal Palace',
                'province' => 'Phnom Penh',
                'address' => 'Royal Palace, Samdach Sothearos Boulevard, Phnom Penh',
                'description' => 'The official residence of the King of Cambodia, showcasing ornate Khmer architecture and manicured gardens.',
                'image' => 'images/places/royal-palace.jpg',
                'latitude' => 11.5636,
                'longitude' => 104.9312,
            ],
            [
                'type' => 'attraction',
                'name' => 'Wat Phnom',
                'province' => 'Phnom Penh',
                'address' => 'Wat Phnom, Street 96, Phnom Penh',
                'description' => 'A peaceful hilltop Buddhist temple and stupa surrounded by trees in the heart of the capital.',
                'image' => 'images/places/wat-phnom.jpg',
                'latitude' => 11.5760,
                'longitude' => 104.9230,
            ],
            [
                'type' => 'attraction',
                'name' => 'Bokor National Park',
                'province' => 'Kampot',
                'address' => 'Bokor National Park, Tuek Chhou, Kampot',
                'description' => 'A misty mountain plateau with old French colonial ruins, lush forest and panoramic coastal views.',
                'image' => 'images/places/bokor-national-park.jpg',
                'latitude' => 10.6271,
                'longitude' => 104.0264,
            ],
            [
                'type' => 'attraction',
                'name' => 'Kampi Irrawaddy Dolphins',
                'province' => 'Kratie',
                'address' => 'Kampi Eco-Tourism, Sambour, Kratie',
                'description' => 'A riverside eco-tourism spot on the Mekong where you can spot rare Irrawaddy dolphins from a local boat.',
                'image' => 'images/places/kampi-dolphins.jpg',
                'latitude' => 12.5980,
                'longitude' => 106.0200,
            ],
            [
                'type' => 'attraction',
                'name' => 'Koh Rong Beach',
                'province' => 'Preah Sihanouk',
                'address' => 'Koh Rong Island, Preah Sihanouk',
                'description' => 'A tropical island escape with white-sand beaches, turquoise water and relaxed beach bungalows.',
                'image' => 'images/places/koh-rong-beach.jpg',
                'latitude' => 10.7333,
                'longitude' => 103.2500,
            ],
            [
                'type' => 'attraction',
                'name' => 'Yeak Laom Lake',
                'province' => 'Ratanakiri',
                'address' => 'Yeak Laom Lake, Banlung, Ratanakiri',
                'description' => 'A stunning circular volcanic crater lake surrounded by dense jungle near Banlung.',
                'image' => 'images/places/yeak-laom-lake.jpg',
                'latitude' => 13.7356,
                'longitude' => 106.9869,
            ],
        ];

        foreach ($places as $place) {
            Place::updateOrCreate(
                ['name' => $place['name'], 'province' => $place['province']],
                [
                    'type' => $place['type'],
                    'description' => $place['description'],
                    'address' => $place['address'],
                    'phone' => null,
                    'image' => $place['image'],
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'user_id' => $local?->id,
                ]
            );
        }
    }
}
