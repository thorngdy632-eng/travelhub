<?php

namespace Tests\Feature;

use App\Enums\FuelType;
use App\Models\FuelPrice;
use App\Models\Message;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'traveler'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_guests_are_redirected_to_login_from_management_pages(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/messages')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/places/create')->assertRedirect('/login');
        $this->get('/fuel/create')->assertRedirect('/login');
    }

    public function test_only_admins_can_access_admin_control_center_and_moderation(): void
    {
        $admin = $this->user('admin');
        $alice = $this->user();
        $bob = $this->user();

        $message = Message::create([
            'sender_id' => $alice->id,
            'receiver_id' => $bob->id,
            'message' => 'Needle in moderation queue',
        ]);

        $this->actingAs($alice)->get('/admin')->assertForbidden();
        $this->actingAs($alice)->get('/admin/messages')->assertForbidden();
        $this->actingAs($alice)->get('/profile')->assertOk()->assertDontSee('Admin control center');

        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Admin control center');
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('System overview')
            ->assertSee('Total users')
            ->assertSee('Admin tools')
            ->assertSee('Message moderation')
            ->assertSee('Needle in moderation queue');

        $this->actingAs($admin)->get('/admin/messages')
            ->assertOk()
            ->assertSee('Message moderation')
            ->assertSee('Needle in moderation queue')
            ->assertSee($alice->name)
            ->assertSee($bob->name);

        $this->actingAs($admin)->get('/admin/messages?q=Needle')
            ->assertOk()
            ->assertSee('Needle in moderation queue');

        $this->actingAs($admin)->from('/admin/messages')
            ->delete("/chat/messages/{$message->id}")
            ->assertRedirect('/admin/messages');
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
    }

    public function test_only_admins_can_manage_users(): void
    {
        $admin = $this->user('admin');
        $traveler = $this->user();
        $other = $this->user();

        $this->actingAs($traveler)->get('/admin/users')->assertForbidden();
        $this->actingAs($traveler)->put("/admin/users/{$other->id}", ['role' => 'admin'])->assertForbidden();
        $this->actingAs($traveler)->delete("/admin/users/{$other->id}")->assertForbidden();
        $this->assertSame('traveler', $other->fresh()->role);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($traveler->name);
        $this->actingAs($admin)->put("/admin/users/{$other->id}", ['role' => 'admin'])
            ->assertRedirect();
        $this->assertSame('admin', $other->fresh()->role);

        $this->actingAs($admin)->delete("/admin/users/{$other->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $other->id]);
    }

    public function test_admin_can_manually_verify_a_users_email(): void
    {
        $admin = $this->user('admin');
        $attacker = $this->user();
        $target = User::factory()->unverified()->create();

        $this->actingAs($attacker)->post("/admin/users/{$target->id}/verify-email")
            ->assertForbidden();

        $this->actingAs($admin)->post("/admin/users/{$target->id}/verify-email")
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->hasVerifiedEmail());
        $this->assertNull($target->email_verification_code);
    }

    public function test_admin_can_reset_a_users_password_from_control_panel(): void
    {
        $admin = $this->user('admin');
        $attacker = $this->user();
        $target = $this->user();

        $this->actingAs($attacker)->get("/admin/users/{$target->id}/reset-password")
            ->assertForbidden();
        $this->actingAs($attacker)->post("/admin/users/{$target->id}/reset-password", [
            'password' => 'NewStrongPass123',
            'password_confirmation' => 'NewStrongPass123',
        ])->assertForbidden();

        $this->actingAs($admin)->get("/admin/users/{$target->id}/reset-password")
            ->assertOk()
            ->assertSee('Set a new password for')
            ->assertSee($target->name);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/reset-password", [
            'password' => 'NewStrongPass123',
            'password_confirmation' => 'NewStrongPass123',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('NewStrongPass123', $target->fresh()->password));

        $this->actingAs($admin)->post("/admin/users/{$target->id}/reset-password", [
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_view_a_users_profile_from_the_users_list(): void
    {
        $admin = $this->user('admin');
        $attacker = $this->user();
        $target = $this->user('local');
        $other = $this->user();

        Place::create([
            'user_id' => $target->id,
            'type' => 'attraction',
            'name' => 'Target Shared Place',
            'province' => 'Phnom Penh',
            'description' => 'A place shared by the target user.',
        ]);
        Message::create([
            'sender_id' => $target->id,
            'receiver_id' => $other->id,
            'message' => 'Hello from the target user',
        ]);

        $this->actingAs($attacker)->get("/admin/users/{$target->id}")->assertForbidden();

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee(route('admin.users.show', $target), false)
            ->assertSee('Profile');

        $this->actingAs($admin)->get("/admin/users/{$target->id}")
            ->assertOk()
            ->assertSee('User profile')
            ->assertSee($target->name)
            ->assertSee($target->email)
            ->assertSee('Places shared')
            ->assertSee('Messages sent')
            ->assertSee('Recent places')
            ->assertSee('Target Shared Place')
            ->assertSee(route('admin.users.reset-password.form', $target), false);
    }

    public function test_admin_cannot_delete_or_demote_themselves(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['role' => 'traveler'])->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_only_admins_can_manage_places(): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Phnom Penh',
                'main' => ['temp' => 30, 'humidity' => 60],
                'wind' => ['speed' => 2],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
        ]);

        $admin = $this->user('admin');
        $traveler = $this->user();

        $place = Place::create([
            'type' => 'attraction',
            'name' => 'Royal Palace',
            'province' => 'Phnom Penh',
            'description' => 'Landmark',
        ]);

        $payload = [
            'type' => 'hotel',
            'name' => 'Riverside Hotel',
            'province' => 'Phnom Penh',
            'description' => 'Near the river',
        ];

        $this->actingAs($traveler)->get('/places')->assertOk();
        $this->actingAs($traveler)->get('/places/create')->assertForbidden();
        $this->actingAs($traveler)->post('/places', $payload)->assertForbidden();
        $this->actingAs($traveler)->put("/places/{$place->id}", $payload)->assertForbidden();
        $this->actingAs($traveler)->delete("/places/{$place->id}")->assertForbidden();
        $this->assertDatabaseHas('places', ['id' => $place->id, 'name' => 'Royal Palace']);

        $this->actingAs($traveler)->post("/places/{$place->id}/favorite")->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $traveler->id, 'place_id' => $place->id]);
        $this->actingAs($traveler)->post("/places/{$place->id}/favorite")->assertRedirect();
        $this->assertDatabaseMissing('favorites', ['user_id' => $traveler->id, 'place_id' => $place->id]);

        $this->actingAs($admin)->get('/places/create')->assertOk();
        $this->actingAs($admin)->post('/places', $payload)->assertRedirect(route('places.index'));
        $this->assertDatabaseHas('places', ['name' => 'Riverside Hotel', 'province' => 'Phnom Penh']);
        $created = Place::where('name', 'Riverside Hotel')->firstOrFail();

        $this->actingAs($admin)->get("/places/{$created->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/places/{$created->id}", array_merge($payload, ['name' => 'Riverside Hotel Updated']))
            ->assertRedirect(route('places.index'));
        $this->assertDatabaseHas('places', ['id' => $created->id, 'name' => 'Riverside Hotel Updated']);

        $this->actingAs($admin)->from('/places')->delete("/places/{$created->id}")->assertRedirect('/places');
        $this->assertDatabaseMissing('places', ['id' => $created->id]);
    }

    public function test_only_admins_can_manage_fuel_prices(): void
    {
        $admin = $this->user('admin');
        $traveler = $this->user();

        $price = FuelPrice::create([
            'province' => 'Phnom Penh',
            'fuel_type' => 'regular',
            'price' => 4100,
            'record_date' => today()->subDay()->toDateString(),
        ]);

        $payload = [
            'province' => 'Phnom Penh',
            'fuel_type' => 'regular',
            'price' => 4200,
            'record_date' => today()->toDateString(),
        ];

        $this->actingAs($traveler)->get('/fuel')->assertOk();
        $this->actingAs($traveler)->get('/fuel/create')->assertForbidden();
        $this->actingAs($traveler)->post('/fuel', $payload)->assertForbidden();
        $this->actingAs($traveler)->get("/fuel/{$price->id}/edit")->assertForbidden();
        $this->actingAs($traveler)->put("/fuel/{$price->id}", $payload)->assertForbidden();
        $this->actingAs($traveler)->delete("/fuel/{$price->id}")->assertForbidden();
        $this->assertDatabaseHas('fuel_prices', ['id' => $price->id, 'price' => 4100]);

        $this->actingAs($admin)->get('/fuel/create')->assertOk();
        $this->actingAs($admin)->post('/fuel', $payload)
            ->assertRedirect(route('fuel.index', ['province' => 'Phnom Penh']));
        $this->assertDatabaseHas('fuel_prices', $payload);
        $created = FuelPrice::where('record_date', today()->toDateString())
            ->where('province', 'Phnom Penh')->firstOrFail();

        // The same province, fuel type and date cannot be entered twice.
        $this->actingAs($admin)->post('/fuel', $payload)->assertSessionHasErrors('record_date');
        $this->assertSame(1, FuelPrice::where('record_date', today()->toDateString())->count());

        $this->actingAs($admin)->get("/fuel/{$created->id}/edit")->assertOk();
        $updated = array_merge($payload, ['price' => 4250, 'fuel_type' => FuelType::Regular->value]);
        $this->actingAs($admin)->put("/fuel/{$created->id}", $updated)
            ->assertRedirect(route('fuel.index', ['province' => 'Phnom Penh']));
        $this->assertDatabaseHas('fuel_prices', ['id' => $created->id, 'price' => 4250]);

        $this->actingAs($admin)->from('/fuel')->delete("/fuel/{$created->id}")->assertRedirect('/fuel');
        $this->assertDatabaseMissing('fuel_prices', ['id' => $created->id]);
    }
}
