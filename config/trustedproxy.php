<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Laravel's TrustProxies middleware reads this value when the app runs
    | behind a load balancer, CDN or reverse proxy. Set TRUSTED_PROXIES=* only
    | when direct access to PHP is blocked, or use a comma-separated list of
    | proxy IP addresses (for example "127.0.0.1,10.0.0.1").
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
