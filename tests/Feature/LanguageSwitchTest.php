<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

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

    public function test_language_can_be_switched_in_one_request_with_a_lang_query_parameter(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard?lang=km')
            ->assertOk()
            ->assertSessionHas('locale', 'km')
            ->assertSee('<html lang="km">', false)
            ->assertSee('សូមស្វាគមន៍')
            ->assertSee('dashboard?lang=zh', false);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('សូមស្វាគមន៍');
    }

    public function test_guest_can_switch_language_with_a_lang_query_parameter(): void
    {
        $this->get('/login?lang=fr')
            ->assertOk()
            ->assertSessionHas('locale', 'fr')
            ->assertSee('<html lang="fr">', false);
    }

    public function test_language_switches_keep_working_repeatedly(): void
    {
        $user = User::factory()->create();

        $expectations = [
            'km' => 'សូមស្វាគមន៍',
            'zh' => '欢迎',
            'fr' => 'Bienvenue',
            'en' => 'Welcome',
            'km' => 'សូមស្វាគមន៍',
        ];

        foreach ($expectations as $locale => $heading) {
            $response = $this->actingAs($user)->get("/dashboard?lang={$locale}");

            $response->assertOk()
                ->assertSee("<html lang=\"{$locale}\">", false)
                ->assertSee($heading);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_language_query_preserves_existing_filters_and_uses_a_relative_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/places?q=Angkor&lang=fr')
            ->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('href="/places?q=Angkor&amp;lang=km"', false);
    }

    public function test_unsupported_lang_query_parameter_is_ignored(): void
    {
        $this->get('/login?lang=de')
            ->assertOk()
            ->assertSessionMissing('locale')
            ->assertSee('<html lang="en">', false);
    }

    public function test_unsupported_language_returns_not_found(): void
    {
        $this->get('/language/de')->assertNotFound();
    }
}
