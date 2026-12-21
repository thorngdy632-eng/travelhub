<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TravelInfoTest extends TestCase
{
    use RefreshDatabase;

    private function fakeExternalApis(): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Phnom Penh',
                'main' => ['temp' => 31.6, 'humidity' => 68],
                'wind' => ['speed' => 2.5],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'time_last_update_unix' => 1790000000,
                'rates' => ['USD' => 1, 'KHR' => 4000, 'THB' => 32.5, 'EUR' => 0.9, 'CNY' => 7.1],
            ]),
        ]);
    }

    public function test_weather_page_shows_faked_api_data_and_handles_unknown_cities(): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::sequence()
                ->push([
                    'name' => 'Phnom Penh',
                    'main' => ['temp' => 31.6, 'humidity' => 68],
                    'wind' => ['speed' => 2.5],
                    'weather' => [['icon' => '01d', 'description' => 'clear sky']],
                ])
                ->push([], 404),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/weather?city=Phnom+Penh')
            ->assertOk()
            ->assertSee('Phnom Penh')
            ->assertSee('32°C')
            ->assertSee('Clear sky')
            ->assertSee('Humidity 68%, wind 2.5 m/s');

        $this->actingAs($user)->get('/weather?city=Atlantis')
            ->assertOk()
            ->assertSee('No weather for Atlantis. Check the spelling or try again shortly.');

        Http::assertSentCount(2);
    }

    public function test_currency_page_converts_faked_rates_and_handles_api_failure(): void
    {
        $this->fakeExternalApis();

        $user = User::factory()->create();

        $this->actingAs($user)->get('/currency?amount=100&from=USD&to=KHR')
            ->assertOk()
            ->assertSee('100.00 USD = 400,000.00 KHR')
            ->assertSee('Per 1 USD')
            ->assertSee('4,000.0000');
    }

    public function test_currency_page_handles_api_failure(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response(['result' => 'error'], 500),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/currency')
            ->assertOk()
            ->assertSee('Exchange rates are unavailable right now. Try again shortly.');
    }
}
