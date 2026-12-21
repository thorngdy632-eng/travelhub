<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ExchangeRateService
{
    /** ['rates' => per 1 USD, 'updated' => unix time], or null on failure. */
    public function latest(): ?array
    {
        if ($cached = Cache::get('rates')) return $cached;

        try {
            $res = Http::timeout(5)->get('https://open.er-api.com/v6/latest/USD');
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
        if (! $res->successful() || $res->json('result') !== 'success') return null;

        $data = [
            'rates' => collect($res->json('rates'))->only(config('travel.currencies'))->all(),
            'updated' => $res->json('time_last_update_unix'),
        ];
        Cache::put('rates', $data, now()->addHour());

        return $data;
    }

    public function convert(float $amount, string $from, string $to, array $rates): float
    {
        return $amount / $rates[$from] * $rates[$to];
    }
}
