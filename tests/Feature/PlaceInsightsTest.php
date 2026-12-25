<?php

namespace Tests\Feature;

use App\Models\FuelPrice;
use App\Models\Place;
use App\Models\User;
use App\Services\PlaceInsightService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlaceInsightsTest extends TestCase
{
    use RefreshDatabase;

    private function fakeWeather(array $overrides = []): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::response(array_merge([
                'name' => 'Siem Reap',
                'main' => ['temp' => 32.4, 'humidity' => 65],
                'wind' => ['speed' => 2.4],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ], $overrides)),
        ]);
    }

    public function test_authenticated_user_location_is_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/user/location', [
            'latitude' => 13.5858,
            'longitude' => 102.9737,
            'accuracy' => 24.5,
        ])->assertOk()->assertJson(['ok' => true]);

        $user->refresh();

        $this->assertEqualsWithDelta(13.5858, $user->latitude, 0.000001);
        $this->assertEqualsWithDelta(102.9737, $user->longitude, 0.000001);
        $this->assertEqualsWithDelta(24.5, $user->location_accuracy, 0.01);
        $this->assertNotNull($user->location_updated_at);
        $this->assertTrue($user->hasLocation());
    }

    public function test_location_update_requires_authentication_and_valid_coordinates(): void
    {
        $this->postJson('/user/location', [
            'latitude' => 13.5858,
            'longitude' => 102.9737,
        ])->assertUnauthorized();

        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/user/location', [
            'latitude' => 120,
            'longitude' => 999,
        ])->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_places_page_shows_distance_fuel_cost_and_destination_weather(): void
    {
        config(['travel.weather_key' => 'test-key']);
        $this->fakeWeather();

        $user = User::factory()->create();
        $user->forceFill([
            'latitude' => 13.5858,
            'longitude' => 102.9737,
            'location_updated_at' => now(),
        ])->save();

        Place::create([
            'type' => 'attraction',
            'name' => 'Angkor Wat',
            'province' => 'Siem Reap',
            'description' => 'Temple complex',
            'latitude' => 13.4125,
            'longitude' => 103.8670,
        ]);

        FuelPrice::create([
            'province' => 'Siem Reap',
            'fuel_type' => 'regular',
            'price' => 4100,
            'record_date' => today()->toDateString(),
        ]);

        $distance = app(PlaceInsightService::class)->distanceKm(13.5858, 102.9737, 13.4125, 103.8670);
        $motoRate = (float) config('travel.vehicle_fuel_rates.motorbike');
        $carRate = (float) config('travel.vehicle_fuel_rates.car');
        $this->assertEqualsWithDelta(2.5, $motoRate, 0.001);
        $this->assertEqualsWithDelta(6.5, $carRate, 0.001);
        $motoLitres = round($distance * $motoRate / 100, 2);
        $carLitres = round($distance * $carRate / 100, 2);
        $motoCost = (int) round($motoLitres * 4100);
        $carCost = (int) round($carLitres * 4100);

        $this->actingAs($user)->get('/places')
            ->assertOk()
            ->assertSee('Angkor Wat')
            ->assertSee('Update location')
            ->assertSee('Fuel estimates are one-way')
            ->assertSee('Motorbike: 2.5 L/100 km')
            ->assertSee('Car: 6.5 L/100 km')
            ->assertSee('Distance from you')
            ->assertSee(number_format(round($distance, 1), 1).' km')
            ->assertSee('Fuel estimate (Motorbike)')
            ->assertSee('Fuel estimate (Car)')
            ->assertSee(number_format($motoLitres, 2).' L')
            ->assertSee(number_format($carLitres, 2).' L')
            ->assertSee(number_format($motoCost).' ៛')
            ->assertSee(number_format($carCost).' ៛')
            ->assertSee('4,100 ៛/L')
            ->assertSee('Weather at destination')
            ->assertSee('32°C')
            ->assertSee('Clear sky');
    }

    public function test_place_detail_shows_both_motorbike_and_car_fuel_estimates(): void
    {
        config(['travel.weather_key' => 'test-key']);
        $this->fakeWeather();

        $user = User::factory()->create();
        $user->forceFill([
            'latitude' => 13.5858,
            'longitude' => 102.9737,
            'location_updated_at' => now(),
        ])->save();

        $place = Place::create([
            'type' => 'attraction',
            'name' => 'Angkor Wat',
            'province' => 'Siem Reap',
            'description' => 'Temple complex',
            'latitude' => 13.4125,
            'longitude' => 103.8670,
        ]);

        FuelPrice::create([
            'province' => 'Siem Reap',
            'fuel_type' => 'regular',
            'price' => 4100,
            'record_date' => today()->toDateString(),
        ]);

        $distance = app(PlaceInsightService::class)->distanceKm(13.5858, 102.9737, 13.4125, 103.8670);
        $motoLitres = round($distance * 2.5 / 100, 2);
        $carLitres = round($distance * 6.5 / 100, 2);

        $this->actingAs($user)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee('Fuel estimate (Motorbike)')
            ->assertSee('Fuel estimate (Car)')
            ->assertSee(number_format($motoLitres, 2).' L')
            ->assertSee(number_format($carLitres, 2).' L')
            ->assertSee(number_format((int) round($motoLitres * 4100)).' ៛')
            ->assertSee(number_format((int) round($carLitres * 4100)).' ៛');
    }

    public function test_places_page_prompts_for_location_and_still_shows_destination_weather(): void
    {
        config(['travel.weather_key' => 'test-key']);
        $this->fakeWeather([
            'name' => 'Phnom Penh',
            'main' => ['temp' => 30.2, 'humidity' => 60],
        ]);

        $user = User::factory()->create();

        Place::create([
            'type' => 'attraction',
            'name' => 'Royal Palace',
            'province' => 'Phnom Penh',
            'description' => 'Royal residence',
        ]);

        $this->actingAs($user)->get('/places')
            ->assertOk()
            ->assertSee('Use my location')
            ->assertSee('Save your location to see distance and fuel cost.')
            ->assertSee('Weather at destination')
            ->assertSee('30°C');
    }

    public function test_admin_can_save_place_coordinates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/places', [
            'type' => 'attraction',
            'name' => 'Koh Ker',
            'province' => 'Preah Vihear',
            'description' => 'Temple site',
            'latitude' => 13.7833,
            'longitude' => 104.5333,
        ])->assertRedirect(route('places.index'));

        $place = Place::where('name', 'Koh Ker')->firstOrFail();
        $this->assertEqualsWithDelta(13.7833, $place->latitude, 0.000001);
        $this->assertEqualsWithDelta(104.5333, $place->longitude, 0.000001);
    }
}
