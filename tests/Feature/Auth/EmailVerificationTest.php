<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailWithCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_screen_has_code_form_and_sending_saves_a_code(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')
            ->assertOk()
            ->assertSee('Verification code')
            ->assertSee('name="code"', false)
            ->assertSee('Verify Email')
            ->assertSee('Resend Verification Email');

        $this->actingAs($user)->post('/email/verification-notification')
            ->assertSessionHas('status', 'verification-link-sent');

        $user->refresh();

        $this->assertNotNull($user->email_verification_code);
        $this->assertNotNull($user->email_verification_code_expires_at);
        Notification::assertSentTo($user, VerifyEmailWithCode::class);
    }

    public function test_email_can_be_verified_with_the_6_digit_code(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification');

        $sentCode = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$sentCode) {
            $sentCode = $notification->code;

            return true;
        });

        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $sentCode);

        $wrongCode = $sentCode === '000000' ? '111111' : '000000';
        $this->actingAs($user)->post('/verify-email/code', ['code' => $wrongCode])
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user)->post('/verify-email/code', ['code' => $sentCode])
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $user->refresh();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNull($user->email_verification_code);
        $this->assertNull($user->email_verification_code_expires_at);
    }

    public function test_expired_verification_code_is_rejected(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification');

        $sentCode = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$sentCode) {
            $sentCode = $notification->code;

            return true;
        });

        $user->forceFill(['email_verification_code_expires_at' => now()->subMinute()])->save();

        $this->actingAs($user)->post('/verify-email/code', ['code' => $sentCode])
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_mail_test_command_reports_success(): void
    {
        Mail::fake();

        $this->artisan('travelhub:test-mail', ['email' => 'thorngdy632@gmail.com'])
            ->assertSuccessful();
    }

    public function test_unconfigured_mailer_auto_verifies_account_when_fallback_enabled(): void
    {
        config([
            'travel.auto_verify_email' => false,
            'travel.auto_verify_on_mail_failure' => true,
            'mail.default' => 'log',
        ]);

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_registration_auto_verifies_when_mail_is_unavailable(): void
    {
        config([
            'travel.auto_verify_email' => false,
            'travel.auto_verify_on_mail_failure' => true,
            'mail.default' => 'log',
        ]);

        $response = $this->post('/register', [
            'name' => 'Mail Unavailable',
            'email' => 'mail-unavailable@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Email delivery is unavailable, so your account was verified automatically.');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->hasVerifiedEmail());
    }
}
