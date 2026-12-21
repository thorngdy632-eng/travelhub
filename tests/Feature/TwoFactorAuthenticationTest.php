<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function enableTwoFactor(User $user): array
    {
        $google = app(Google2FA::class);

        $this->actingAs($user)->get('/2fa')
            ->assertOk()
            ->assertSee('Two-factor authentication')
            ->assertSee('<svg', false);

        $secret = decrypt($user->fresh()->two_factor_secret);

        $response = $this->actingAs($user)->post('/2fa', [
            'code' => $google->getCurrentOtp($secret),
        ]);

        $response->assertRedirect(route('2fa.show'))->assertSessionHasNoErrors()->assertSessionHas('codes');

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);

        return [$secret, session('codes')];
    }

    public function test_two_factor_settings_renders_qr_and_encrypts_the_secret(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/2fa')
            ->assertOk()
            ->assertSee('Two-factor authentication')
            ->assertSee('<svg', false);

        $user->refresh();

        $this->assertNotNull($user->two_factor_secret);
        $secret = decrypt($user->two_factor_secret);
        $this->assertSame(32, strlen($secret));
        $this->assertStringNotContainsString($secret, $user->two_factor_secret);
    }

    public function test_two_factor_user_must_pass_challenge_before_accessing_protected_pages(): void
    {
        $user = User::factory()->create();
        [$secret] = $this->enableTwoFactor($user);

        // Simulate a fresh login for a user who already has 2FA enabled.
        $this->actingAs($user)->flushSession();

        foreach (['/dashboard', '/fuel', '/places', '/chat', '/profile', '/admin/users'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('2fa.challenge'));
        }

        $this->actingAs($user)->getJson('/dashboard')->assertForbidden();

        $this->actingAs($user)->get('/2fa/challenge')
            ->assertOk()
            ->assertSee('Enter your 6-digit code or a recovery code.');

        $this->actingAs($user)->post('/2fa/challenge', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertNull(session('2fa_passed'));

        // A code from a later window is accepted; the earlier enable code is kept in the replay cache.
        Cache::forget("otp:{$user->id}");
        $this->actingAs($user)->post('/2fa/challenge', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertRedirect(route('dashboard'))->assertSessionHas('2fa_passed', $user->id);

        $this->actingAs($user)->withSession(['2fa_passed' => $user->id])
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_recovery_code_can_only_be_used_once(): void
    {
        $user = User::factory()->create();
        [, $codes] = $this->enableTwoFactor($user);

        $this->actingAs($user)->flushSession();

        $this->actingAs($user)->post('/2fa/challenge', ['code' => $codes[0]])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('2fa_passed', $user->id);

        $this->actingAs($user)->flushSession();

        $this->actingAs($user)->post('/2fa/challenge', ['code' => $codes[0]])
            ->assertSessionHasErrors('code');
        $this->assertNull(session('2fa_passed'));
    }

    public function test_two_factor_can_be_disabled_with_the_current_password(): void
    {
        $user = User::factory()->create();
        $this->enableTwoFactor($user);

        $this->actingAs($user)->withSession(['2fa_passed' => $user->id])
            ->delete('/2fa', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);

        $this->actingAs($user)->withSession(['2fa_passed' => $user->id])
            ->delete('/2fa', ['password' => 'password'])
            ->assertRedirect(route('2fa.show'))
            ->assertSessionMissing('2fa_passed');

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }
}
