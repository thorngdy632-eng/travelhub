<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TravelInfoTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function fakeOpenMeteo(): array
    {
        $today = CarbonImmutable::now('Asia/Bangkok')->toDateString();
        $times = $temps = $feels = $humidity = $rain = $wind = $codes = $isDay = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $times[] = sprintf('%sT%02d:00', $today, $hour);
            $temps[] = 26 + intdiv($hour, 2);
            $feels[] = 28 + intdiv($hour, 2);
            $humidity[] = 70 - ($hour % 10);
            $rain[] = $hour % 3 === 0 ? 20 : 10;
            $wind[] = 1.5;
            $codes[] = $hour === 6 ? 1 : 3;
            $isDay[] = ($hour >= 6 && $hour < 18) ? 1 : 0;
        }

        return [
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [[
                    'name' => 'Phnom Penh',
                    'latitude' => 11.56245,
                    'longitude' => 104.91601,
                    'country_code' => 'KH',
                ]],
            ]),
            'api.open-meteo.com/*' => Http::response([
                'timezone' => 'Asia/Bangkok',
                'current' => [
                    'temperature_2m' => 30.4,
                    'relative_humidity_2m' => 70,
                    'weather_code' => 1,
                    'wind_speed_10m' => 2.34,
                    'is_day' => 1,
                ],
                'hourly' => [
                    'time' => $times,
                    'temperature_2m' => $temps,
                    'apparent_temperature' => $feels,
                    'relative_humidity_2m' => $humidity,
                    'precipitation_probability' => $rain,
                    'wind_speed_10m' => $wind,
                    'weather_code' => $codes,
                    'is_day' => $isDay,
                ],
            ]),
        ];
    }

    private function openWeatherCallCount(): int
    {
        return collect(Http::recorded())
            ->filter(fn ($pair) => str_contains($pair[0]->url(), 'api.openweathermap.org'))
            ->count();
    }

    private function fakeExternalApis(): void
    {
        config(['travel.weather_key' => 'test-key']);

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
        config(['travel.weather_key' => 'test-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::sequence()
                ->push([
                    'name' => 'Phnom Penh',
                    'main' => ['temp' => 31.6, 'humidity' => 68],
                    'wind' => ['speed' => 2.5],
                    'weather' => [['icon' => '01d', 'description' => 'clear sky']],
                ])
                ->push([], 404),
        ], $this->fakeOpenMeteo()));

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

        $this->assertSame(2, $this->openWeatherCallCount());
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

    public function test_weather_page_uses_open_meteo_when_the_key_is_missing(): void
    {
        config(['travel.weather_key' => null]);
        Http::fake($this->fakeOpenMeteo());

        $user = User::factory()->create();

        $this->actingAs($user)->get('/weather')
            ->assertOk()
            ->assertSee('Phnom Penh')
            ->assertSee('30°C')
            ->assertSee('Mainly clear')
            ->assertSee('Open-Meteo')
            ->assertSee('Hourly forecast');
        Http::assertSentCount(4);
    }

    public function test_weather_page_falls_back_when_openweather_rejects_the_key(): void
    {
        config(['travel.weather_key' => 'invalid-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::response(['cod' => 401, 'message' => 'Invalid API key'], 401),
        ], $this->fakeOpenMeteo()));

        $user = User::factory()->create();

        $this->actingAs($user)->get('/weather')
            ->assertOk()
            ->assertSee('Phnom Penh')
            ->assertSee('30°C')
            ->assertSee('Mainly clear')
            ->assertSee('Open-Meteo');
        Http::assertSentCount(5);
    }

    public function test_weather_page_shows_hourly_forecast_for_the_selected_time_range(): void
    {
        config(['travel.weather_key' => 'test-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Phnom Penh',
                'main' => ['temp' => 31.6, 'humidity' => 68],
                'wind' => ['speed' => 2.5],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
        ], $this->fakeOpenMeteo()));

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/weather?city=Phnom+Penh&from=6&to=10')
            ->assertOk()
            ->assertSee('Hourly forecast')
            ->assertSee('06:00')
            ->assertSee('10:00')
            ->assertSee('Feels like')
            ->assertSee('Humidity')
            ->assertSee('Wind')
            ->assertSee('Rain chance')
            ->assertSee('29°C')
            ->assertSee('31°C');

        $this->assertSame(5, substr_count($response->getContent(), 'th-hourly-condition'));
    }

    public function test_weather_page_has_cambodian_city_dropdown_and_resolves_province_aliases(): void
    {
        config(['travel.weather_key' => 'test-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Sisophon',
                'main' => ['temp' => 30.2, 'humidity' => 65],
                'wind' => ['speed' => 2.1],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
        ], $this->fakeOpenMeteo()));

        $user = User::factory()->create();

        $this->actingAs($user)->get('/weather?city=Banteay+Meanchey')
            ->assertOk()
            ->assertSee('id="weather-city"', false)
            ->assertSee('name="city"', false)
            ->assertSee('Phnom Penh')
            ->assertSee('Siem Reap')
            ->assertSee('Banteay Meanchey')
            ->assertSee('Weather in Banteay Meanchey');

        Http::assertSent(fn ($request) => ($request->data()['q'] ?? null) === 'Sisophon');
    }

    public function test_weather_description_is_translated_for_khmer_locale(): void
    {
        config(['travel.weather_key' => 'test-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Phnom Penh',
                'main' => ['temp' => 31.6, 'humidity' => 68],
                'wind' => ['speed' => 2.5],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
        ], $this->fakeOpenMeteo()));

        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['locale' => 'km'])->get('/weather')
            ->assertOk()
            ->assertSee('មេឃស្រឡះ')
            ->assertSee('ការព្យាករណ៍តាមម៉ោង');
    }

    public function test_weather_api_failures_are_cached_briefly(): void
    {
        config(['travel.weather_key' => 'test-key']);
        Http::fake(array_merge([
            'api.openweathermap.org/*' => Http::response([], 500),
        ], $this->fakeOpenMeteo()));

        $user = User::factory()->create();

        $this->actingAs($user)->get('/weather')->assertOk();
        $this->actingAs($user)->get('/weather')->assertOk();

        $this->assertSame(1, $this->openWeatherCallCount());
        Http::assertSentCount(3);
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
        $this->actingAs($user)->get('/currency')
            ->assertOk()
            ->assertSee('Exchange rates are unavailable right now. Try again shortly.');

        Http::assertSentCount(1);
    }
}
