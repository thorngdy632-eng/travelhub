<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switcher_is_visible_on_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('language-switcher', false)
            ->assertSee('English');
    }

    public function test_authenticated_user_can_switch_language(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/dashboard')
            ->get('/language/km')
            ->assertRedirect('/dashboard');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('សូមស្វាគមន៍')
            ->assertSee('ផ្ទាំងគ្រប់គ្រង');
    }

    public function test_unsupported_language_returns_not_found(): void
    {
        $this->get('/language/de')->assertNotFound();
    }
}
