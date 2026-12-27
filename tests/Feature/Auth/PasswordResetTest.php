<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_server_console_command_can_reset_a_users_password(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->artisan('travelhub:reset-password', [
            'email' => 'reset@example.com',
            '--password' => 'NewStrongPass123',
        ])->assertSuccessful();

        $this->assertTrue(Hash::check('NewStrongPass123', $user->fresh()->password));
    }

    public function test_forgot_password_shows_error_when_mail_transport_fails(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);

        Password::shouldReceive('sendResetLink')
            ->once()
            ->andThrow(new \RuntimeException('Network error'));

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');
    }

    public function test_forgot_password_warns_when_mail_delivery_is_unavailable_in_production(): void
    {
        Notification::fake();

        $this->app->detectEnvironment(fn () => 'production');
        config(['mail.default' => 'log']);

        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Email delivery is not configured on this server.');

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }
}
