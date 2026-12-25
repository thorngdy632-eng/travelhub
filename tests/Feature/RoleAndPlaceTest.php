<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Database\Seeders\PlaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAndPlaceTest extends TestCase
{
    use RefreshDatabase;

    private function fakeWeather(): void
    {
        config(['travel.weather_key' => 'test-key']);

        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Siem Reap',
                'main' => ['temp' => 30, 'humidity' => 60],
                'wind' => ['speed' => 2],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'time_last_update_unix' => 1790000000,
                'rates' => ['USD' => 1, 'KHR' => 4000, 'THB' => 32.5, 'EUR' => 0.9, 'CNY' => 7.1],
            ]),
        ]);
    }

    public function test_local_person_can_create_update_and_delete_their_own_place(): void
    {
        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);
        $payload = [
            'type' => 'attraction',
            'name' => 'Kampot Pepper Farm',
            'province' => 'Kampot',
            'description' => 'Local pepper plantation',
            'latitude' => 10.6104,
            'longitude' => 104.1819,
        ];

        $this->actingAs($local)->get('/places/create')->assertOk();
        $this->actingAs($local)->post('/places', $payload)->assertRedirect(route('places.index'));

        $place = Place::where('name', 'Kampot Pepper Farm')->firstOrFail();
        $this->assertSame($local->id, $place->user_id);

        $this->actingAs($local)->get("/places/{$place->id}/edit")->assertOk();
        $this->actingAs($local)->put("/places/{$place->id}", array_merge($payload, ['name' => 'Kampot Pepper Estate']))
            ->assertRedirect(route('places.index'));
        $this->assertDatabaseHas('places', ['id' => $place->id, 'name' => 'Kampot Pepper Estate']);

        $this->actingAs($local)->delete("/places/{$place->id}")->assertRedirect();
        $this->assertDatabaseMissing('places', ['id' => $place->id]);
    }

    public function test_any_place_owner_can_edit_and_delete_their_shared_place(): void
    {
        $traveler = User::factory()->create(['role' => User::ROLE_TRAVELER]);
        $place = Place::create([
            'user_id' => $traveler->id,
            'type' => 'Homestay',
            'name' => 'Riverside Homestay',
            'province' => 'Kampot',
            'description' => 'Family run guesthouse',
        ]);

        $this->actingAs($traveler)->get('/places')
            ->assertOk()
            ->assertSee(route('places.edit', $place), false)
            ->assertSee(route('places.destroy', $place), false);

        $this->actingAs($traveler)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee('Edit place')
            ->assertSee('Delete');

        $this->actingAs($traveler)->get("/places/{$place->id}/edit")->assertOk();
        $this->actingAs($traveler)->put("/places/{$place->id}", [
            'type' => 'Homestay',
            'name' => 'Riverside Homestay Updated',
            'province' => 'Kampot',
            'description' => 'Family run guesthouse',
        ])->assertRedirect(route('places.index'));
        $this->assertDatabaseHas('places', [
            'id' => $place->id,
            'name' => 'Riverside Homestay Updated',
        ]);

        $this->actingAs($traveler)->delete("/places/{$place->id}")->assertRedirect();
        $this->assertDatabaseMissing('places', ['id' => $place->id]);
    }

    public function test_place_owner_can_upload_replace_and_remove_a_place_image(): void
    {
        Storage::fake('public');

        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);
        $traveler = User::factory()->create(['role' => User::ROLE_TRAVELER]);

        $this->actingAs($local)->get('/places/create')
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false)
            ->assertSee('Place image');

        $this->actingAs($local)->post('/places', [
            'type' => 'Organic Farm',
            'name' => 'Photo Farm',
            'province' => 'Siem Reap',
            'description' => 'A farm with a shared photo',
            'image' => UploadedFile::fake()->create('farm.jpg', 120, 'image/jpeg'),
        ])->assertRedirect(route('places.index'));

        $place = Place::where('name', 'Photo Farm')->firstOrFail();
        $this->assertNotNull($place->image);
        Storage::disk('public')->assertExists($place->image);

        $this->actingAs($traveler)->get('/places')
            ->assertOk()
            ->assertSee('Photo Farm')
            ->assertSee($place->imageUrl(), false);

        $this->actingAs($traveler)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee($place->imageUrl(), false);

        $oldImage = $place->image;
        $this->actingAs($local)->put("/places/{$place->id}", [
            'type' => 'Organic Farm',
            'name' => 'Photo Farm',
            'province' => 'Siem Reap',
            'description' => 'A farm with a shared photo',
            'image' => UploadedFile::fake()->create('new-farm.png', 140, 'image/png'),
        ])->assertRedirect(route('places.index'));

        $place->refresh();
        $this->assertNotSame($oldImage, $place->image);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($place->image);

        $newImage = $place->image;
        $this->actingAs($local)->delete("/places/{$place->id}")->assertRedirect();
        $this->assertDatabaseMissing('places', ['id' => $place->id]);
        Storage::disk('public')->assertMissing($newImage);
    }

    public function test_local_person_and_traveler_cannot_manage_another_persons_place_but_admin_can(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_LOCAL]);
        $otherLocal = User::factory()->create(['role' => User::ROLE_LOCAL]);
        $traveler = User::factory()->create(['role' => User::ROLE_TRAVELER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $place = Place::create([
            'user_id' => $owner->id,
            'type' => 'attraction',
            'name' => 'Bokor National Park',
            'province' => 'Kampot',
            'description' => 'Mountain viewpoint',
        ]);

        $payload = [
            'type' => 'attraction',
            'name' => 'Bokor Updated',
            'province' => 'Kampot',
            'description' => 'Mountain viewpoint',
        ];

        $this->actingAs($traveler)->get("/places/{$place->id}/edit")->assertForbidden();
        $this->actingAs($otherLocal)->get("/places/{$place->id}/edit")->assertForbidden();
        $this->actingAs($otherLocal)->put("/places/{$place->id}", $payload)->assertForbidden();
        $this->actingAs($otherLocal)->delete("/places/{$place->id}")->assertForbidden();

        $this->actingAs($admin)->get("/places/{$place->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/places/{$place->id}", $payload)->assertRedirect(route('places.index'));
        $this->assertDatabaseHas('places', ['id' => $place->id, 'name' => 'Bokor Updated']);

        $this->actingAs($admin)->delete("/places/{$place->id}")->assertRedirect();
        $this->assertDatabaseMissing('places', ['id' => $place->id]);
    }

    public function test_traveler_can_view_local_person_post_and_contact_them(): void
    {
        $this->fakeWeather();

        $local = User::factory()->create(['name' => 'Sokha Local', 'role' => User::ROLE_LOCAL]);
        $traveler = User::factory()->create(['role' => User::ROLE_TRAVELER]);
        $place = Place::create([
            'user_id' => $local->id,
            'type' => 'attraction',
            'name' => 'Angkor Wat',
            'province' => 'Siem Reap',
            'description' => 'Sunrise at the temple',
            'latitude' => 13.4125,
            'longitude' => 103.8670,
        ]);

        $this->actingAs($traveler)->get('/places')
            ->assertOk()
            ->assertSee('Angkor Wat')
            ->assertSee('Sokha Local')
            ->assertSee(route('places.show', $place), false)
            ->assertSee('View details');

        $this->actingAs($traveler)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee('Angkor Wat')
            ->assertSee('Sokha Local')
            ->assertSee('Local person')
            ->assertSee('Contact local person')
            ->assertSee(route('chat.show', $local), false);
    }

    public function test_local_person_can_share_a_place_location_and_traveler_sees_map_link(): void
    {
        $this->fakeWeather();

        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);
        $traveler = User::factory()->create(['role' => User::ROLE_TRAVELER]);

        $this->actingAs($local)->get('/dashboard')
            ->assertOk()
            ->assertSee('Share a place')
            ->assertSee(route('places.create'), false);
        $this->actingAs($traveler)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Share a place');

        $this->actingAs($local)->get('/places/create')
            ->assertOk()
            ->assertSee('id="place-use-location"', false)
            ->assertSee('Use my current location');

        $place = Place::create([
            'user_id' => $local->id,
            'type' => 'attraction',
            'name' => 'Local Farm',
            'province' => 'Siem Reap',
            'description' => 'A farm visit shared by a local person',
            'latitude' => 13.4125,
            'longitude' => 103.8670,
        ]);

        $this->actingAs($traveler)->get("/places/{$place->id}")
            ->assertOk()
            ->assertSee('View on map')
            ->assertSee('13.412500,103.867000', false)
            ->assertSee('Contact local person');
    }

    public function test_local_person_can_type_a_custom_place_type(): void
    {
        $local = User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->actingAs($local)->get('/places/create')
            ->assertOk()
            ->assertSee('name="type"', false)
            ->assertDontSee('<select id="place-type"', false)
            ->assertDontSee('name="price_usd"', false);

        $this->actingAs($local)->post('/places', [
            'type' => 'Organic Farm',
            'name' => 'Green Farm',
            'province' => 'Siem Reap',
            'description' => 'A farm shared by a local farmer',
        ])->assertRedirect(route('places.index'));

        $this->assertDatabaseHas('places', [
            'name' => 'Green Farm',
            'type' => 'Organic Farm',
        ]);

        $this->actingAs($local)->get('/places?'.http_build_query(['type' => 'Organic Farm']))
            ->assertOk()
            ->assertSee('Green Farm');
    }

    public function test_place_seeder_creates_ten_cambodian_places_with_images(): void
    {
        User::factory()->create(['role' => User::ROLE_LOCAL]);

        $this->seed(PlaceSeeder::class);

        $this->assertDatabaseCount('places', 10);
        $places = Place::with('owner')->get();
        $this->assertTrue($places->every(fn (Place $place) => $place->image !== null
            && $place->address !== null
            && file_exists(public_path($place->image))
            && in_array($place->province, config('travel.provinces'), true)
            && $place->owner !== null));
        $this->assertDatabaseMissing('places', ['name' => 'Ambulance']);
        $this->assertDatabaseMissing('places', ['name' => 'Fire']);
        $this->assertDatabaseMissing('places', ['name' => 'Police']);
    }

    public function test_admin_can_change_a_user_to_local_person(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_TRAVELER]);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", ['role' => 'local'])
            ->assertRedirect();

        $this->assertSame('local', $user->fresh()->role);
    }
}
