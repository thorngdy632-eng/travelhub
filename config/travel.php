<?php
return [
    'weather_key' => env('OPENWEATHER_KEY'),
    'city' => 'Phnom Penh',
    'currencies' => ['USD', 'KHR', 'THB', 'EUR', 'CNY'],
    'provinces' => explode(',', 'Banteay Meanchey,Battambang,Kampong Cham,Kampong Chhnang,Kampong Speu,Kampong Thom,Kampot,Kandal,Kep,Koh Kong,Kratie,Mondulkiri,Oddar Meanchey,Pailin,Phnom Penh,Preah Sihanouk,Preah Vihear,Prey Veng,Pursat,Ratanakiri,Siem Reap,Stung Treng,Svay Rieng,Takeo,Tbong Khmum'),
    'demo_admin_password' => env('DEMO_ADMIN_PASSWORD') ?: 'admin@123',
    'demo_traveler_password' => env('DEMO_TRAVELER_PASSWORD') ?: 'password',
];
