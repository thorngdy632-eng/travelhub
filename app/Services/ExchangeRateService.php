<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ExchangeRateService
{
    private const FAILURE_TTL_MINUTES = 2;

    /** ['rates' => per 1 USD, 'updated' => unix time], or null on failure. */
    public function latest(): ?array
    {
        $cached = Cache::get('rates');
        if (is_array($cached)) {
            return ($cached['unavailable'] ?? false) ? null : $cached;
        }

        try {
            $res = Http::timeout(5)->get('https://open.er-api.com/v6/latest/USD');
        } catch (\Throwable $e) {
            report($e);
            $this->cacheFailure();

            return null;
        }
        if (! $res->successful() || $res->json('result') !== 'success') {
            $this->cacheFailure();

            return null;
        }

        $data = [
            'rates' => collect($res->json('rates'))->only(config('travel.currencies'))->all(),
            'updated' => $res->json('time_last_update_unix'),
        ];
        Cache::put('rates', $data, now()->addHour());

        return $data;
    }

    private function cacheFailure(): void
    {
        Cache::put('rates', ['unavailable' => true], now()->addMinutes(self::FAILURE_TTL_MINUTES));
    }

    public function convert(float $amount, string $from, string $to, array $rates): float
    {
        return $amount / $rates[$from] * $rates[$to];
    }
}
