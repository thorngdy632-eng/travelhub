<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertSame('traveler', auth()->user()->role);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_new_users_can_register_as_local_person(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Local person')
            ->assertSee('Traveler')
            ->assertDontSee('value="admin"', false);

        $response = $this->post('/register', [
            'name' => 'Local Guide',
            'email' => 'local@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'local',
        ]);

        $this->assertAuthenticated();
        $this->assertSame('local', auth()->user()->role);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_cannot_choose_the_admin_role(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Not Admin',
            'email' => 'not-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertRedirect('/register')->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'not-admin@example.com']);
    }
}
