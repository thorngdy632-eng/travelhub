<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlaceGeocodingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_plus_code_is_decoded_to_coordinates(): void
    {
        $geocoder = app(GeocodingService::class);

        $this->assertSame('7P54HXPF+8F', $geocoder->encodePlusCode(13.5858, 102.9737));
        $this->assertSame(
            ['lat' => 13.579438, 'lng' => 102.928938],
            $geocoder->decodePlusCode('HWHH+QH', 13.5884, 102.9700)
        );
        $this->assertSame(
            ['lat' => 13.579438, 'lng' => 102.928938],
            $geocoder->decodePlusCode('7P54HWHH+QH', 0, 0)
        );
    }

    public function test_plus_code_address_resolves_through_geocode_endpoint(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '13.5884', 'lon' => '102.9700'],
            ]),
        ]);

        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->actingAs($local)->getJson(route('places.geocode', [
            'address' => 'HWHH+QH Serei Saophoan',
            'province' => 'Banteay Meanchey',
        ]))
            ->assertOk()
            ->assertExactJson([
                'lat' => 13.579438,
                'lng' => 102.928938,
            ]);
    }

    public function test_street_address_uses_nominatim_and_returns_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '13.412521', 'lon' => '103.866592'],
            ]),
        ]);

        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->actingAs($local)->getJson(route('places.geocode', [
            'address' => 'Angkor Wat',
            'province' => 'Siem Reap',
        ]))
            ->assertOk()
            ->assertExactJson([
                'lat' => 13.412521,
                'lng' => 103.866592,
            ]);

        Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'q=Angkor Wat, Siem Reap, Cambodia')
            && str_contains($request->url(), 'countrycodes=kh'));
    }

    public function test_unresolvable_address_returns_a_validation_style_error(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([]),
        ]);

        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->actingAs($local)->getJson(route('places.geocode', [
            'address' => 'Some place that does not exist',
            'province' => 'Siem Reap',
        ]))
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_place_form_has_address_field_and_place_stores_and_displays_it(): void
    {
        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->actingAs($local)->get('/places/create')
            ->assertOk()
            ->assertSee('name="address"', false)
            ->assertSee('id="place-address"', false)
            ->assertSee('id="place-resolve-address"', false)
            ->assertSee('data-geocode-url="'.route('places.geocode').'"', false)
            ->assertSee('id="place-address-status"', false)
            ->assertSee('Find coordinates');

        $this->actingAs($local)->post('/places', [
            'type' => 'attraction',
            'name' => 'Serei Saophoan Market',
            'province' => 'Banteay Meanchey',
            'description' => 'A local market near the plus code',
            'address' => 'HWHH+QH Serei Saophoan',
            'latitude' => 13.579438,
            'longitude' => 102.928938,
        ])->assertRedirect(route('places.index'));

        $place = Place::where('name', 'Serei Saophoan Market')->firstOrFail();
        $this->assertSame('HWHH+QH Serei Saophoan', $place->address);

        $this->actingAs($local)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee('HWHH+QH Serei Saophoan');
    }
}
