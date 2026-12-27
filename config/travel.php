<?php

return [
    'weather_key' => env('OPENWEATHER_KEY'),
    'city' => 'Phnom Penh',
    'currencies' => ['USD', 'KHR', 'THB', 'EUR', 'CNY'],
    'provinces' => explode(',', 'Banteay Meanchey,Battambang,Kampong Cham,Kampong Chhnang,Kampong Speu,Kampong Thom,Kampot,Kandal,Kep,Koh Kong,Kratie,Mondulkiri,Oddar Meanchey,Pailin,Phnom Penh,Preah Sihanouk,Preah Vihear,Prey Veng,Pursat,Ratanakiri,Siem Reap,Stung Treng,Svay Rieng,Takeo,Tbong Khmum'),
    // Weather dropdown: province/city label => place name used for weather lookup.
    'weather_places' => [
        'Phnom Penh' => 'Phnom Penh',
        'Banteay Meanchey' => 'Sisophon',
        'Battambang' => 'Battambang',
        'Kampong Cham' => 'Kampong Cham',
        'Kampong Chhnang' => 'Kampong Chhnang',
        'Kampong Speu' => 'Kampong Speu',
        'Kampong Thom' => 'Kampong Thom',
        'Kampot' => 'Kampot',
        'Kandal' => 'Ta Khmau',
        'Kep' => 'Krong Kep',
        'Koh Kong' => 'Koh Kong',
        'Kratie' => 'Kratie',
        'Mondulkiri' => 'Sen Monorom',
        'Oddar Meanchey' => 'Samraong',
        'Pailin' => 'Pailin',
        'Preah Sihanouk' => 'Sihanoukville',
        'Preah Vihear' => 'Preah Vihear',
        'Prey Veng' => 'Prey Veng',
        'Pursat' => 'Pursat',
        'Ratanakiri' => 'Banlung',
        'Siem Reap' => 'Siem Reap',
        'Stung Treng' => 'Stung Treng',
        'Svay Rieng' => 'Svay Rieng',
        'Takeo' => 'Takeo',
        'Tbong Khmum' => 'Suong',
    ],
    // Approximate province/capital coordinates used for distance and fuel estimates.
    'province_coordinates' => [
        'Banteay Meanchey' => ['lat' => 13.5858, 'lng' => 102.9737],
        'Battambang' => ['lat' => 13.0957, 'lng' => 103.2022],
        'Kampong Cham' => ['lat' => 11.9934, 'lng' => 105.4645],
        'Kampong Chhnang' => ['lat' => 12.2500, 'lng' => 104.6667],
        'Kampong Speu' => ['lat' => 11.4533, 'lng' => 104.5208],
        'Kampong Thom' => ['lat' => 12.7111, 'lng' => 104.8887],
        'Kampot' => ['lat' => 10.6104, 'lng' => 104.1819],
        'Kandal' => ['lat' => 11.4833, 'lng' => 104.9500],
        'Kep' => ['lat' => 10.4829, 'lng' => 104.3164],
        'Koh Kong' => ['lat' => 11.6153, 'lng' => 102.9838],
        'Kratie' => ['lat' => 12.4881, 'lng' => 106.0188],
        'Mondulkiri' => ['lat' => 12.4558, 'lng' => 107.1881],
        'Oddar Meanchey' => ['lat' => 14.1818, 'lng' => 103.5176],
        'Pailin' => ['lat' => 12.8489, 'lng' => 102.6093],
        'Phnom Penh' => ['lat' => 11.5564, 'lng' => 104.9282],
        'Preah Sihanouk' => ['lat' => 10.6253, 'lng' => 103.5234],
        'Preah Vihear' => ['lat' => 13.8073, 'lng' => 104.9810],
        'Prey Veng' => ['lat' => 11.4868, 'lng' => 105.3253],
        'Pursat' => ['lat' => 12.5388, 'lng' => 103.9192],
        'Ratanakiri' => ['lat' => 13.7394, 'lng' => 106.9872],
        'Siem Reap' => ['lat' => 13.3671, 'lng' => 103.8448],
        'Stung Treng' => ['lat' => 13.5259, 'lng' => 105.9683],
        'Svay Rieng' => ['lat' => 11.0879, 'lng' => 105.7994],
        'Takeo' => ['lat' => 10.9908, 'lng' => 104.7850],
        'Tbong Khmum' => ['lat' => 11.9118, 'lng' => 105.6582],
    ],
    // Average fuel use for a one-way trip estimate.
    // Fuel consumption in litres per 100 km for the two travel modes.
    'vehicle_fuel_rates' => [
        'motorbike' => (float) env('TRAVEL_MOTORBIKE_FUEL_L_PER_100KM', env('TRAVEL_FUEL_L_PER_100KM', 2.5)),
        'car' => (float) env('TRAVEL_CAR_FUEL_L_PER_100KM', 6.5),
    ],
    // Nominatim requires an identifying User-Agent with contact information.
    'geocoding_user_agent' => env('GEOCODING_USER_AGENT') ?: 'TravelHub Cambodia (Laravel travel guide)',
    'demo_admin_password' => env('DEMO_ADMIN_PASSWORD') ?: 'admin@123',
    'demo_local_password' => env('DEMO_LOCAL_PASSWORD') ?: 'password',
    'demo_traveler_password' => env('DEMO_TRAVELER_PASSWORD') ?: 'password',
    // Local defaults to auto-verify so no SMTP is needed. Production defaults
    // to real email verification, but hosting can explicitly set
    // AUTO_VERIFY_EMAIL=true in .env if email delivery is unavailable.
    // Automated tests always verify the real email/code flow.
    'auto_verify_email' => env('APP_ENV', 'production') !== 'testing'
        && filter_var(env('AUTO_VERIFY_EMAIL', env('APP_ENV', 'production') === 'local'), FILTER_VALIDATE_BOOL),
    // In production, don't trap users when SMTP is missing/misconfigured:
    // auto-verify when mail is not deliverable or sending fails. Set
    // AUTO_VERIFY_ON_MAIL_FAILURE=false to require email strictly.
    'auto_verify_on_mail_failure' => env('APP_ENV', 'production') !== 'testing'
        && filter_var(env('AUTO_VERIFY_ON_MAIL_FAILURE', env('APP_ENV', 'production') === 'production'), FILTER_VALIDATE_BOOL),
    // Local demo convenience: /forgot-password shows a direct reset form with
    // no email. Enabled only when APP_ENV=local unless explicitly overridden;
    // keep disabled on a public production site.
    'allow_direct_password_reset' => env('APP_ENV', 'production') !== 'testing'
        && filter_var(env('ALLOW_DIRECT_PASSWORD_RESET', env('APP_ENV', 'production') === 'local'), FILTER_VALIDATE_BOOL),
];
