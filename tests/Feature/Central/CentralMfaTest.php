<?php

namespace Tests\Feature\Central;

use App\Models\User;
use App\Services\Security\TotpAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CentralMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_enroll_mfa_and_secret_is_encrypted_at_rest(): void
    {
        $admin = $this->centralAdmin();
        $totp = app(TotpAuthenticator::class);
        $secret = $totp->generateSecret();
        $code = $totp->codeAt($secret, intdiv(time(), 30));

        $this->actingAs($admin)
            ->withSession(['central_mfa_setup_secret' => $secret])
            ->post(route('central.security.mfa.confirm'), ['code' => $code])
            ->assertRedirect(route('central.security.mfa'))
            ->assertSessionHas('central_mfa_recovery_codes');

        $admin->refresh();
        $this->assertTrue($admin->hasCentralMfa());
        $this->assertCount(8, $admin->central_mfa_recovery_codes);
        $this->assertNotSame($secret, DB::table('users')->where('id', $admin->getKey())->value('central_mfa_secret'));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.auth.mfa_enabled',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_mfa_enabled_admin_must_complete_challenge_and_totp_cannot_be_replayed(): void
    {
        $totp = app(TotpAuthenticator::class);
        $secret = $totp->generateSecret();
        $admin = $this->centralAdmin([
            'central_mfa_secret' => $secret,
            'central_mfa_recovery_codes' => [],
            'central_mfa_confirmed_at' => now(),
        ]);
        $code = $totp->codeAt($secret, intdiv(time(), 30));

        $this->post(route('central.login.store'), [
            'email' => $admin->email,
            'password' => 'CentralStrongPass123!',
        ])->assertRedirect(route('central.mfa.challenge'));
        $this->assertGuest();

        $this->post(route('central.mfa.challenge.store'), ['code' => $code])
            ->assertRedirect(route('central.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('central.logout'));
        $this->post(route('central.login.store'), [
            'email' => $admin->email,
            'password' => 'CentralStrongPass123!',
        ])->assertRedirect(route('central.mfa.challenge'));
        $this->post(route('central.mfa.challenge.store'), ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_is_single_use(): void
    {
        $totp = app(TotpAuthenticator::class);
        $secret = $totp->generateSecret();
        $recovery = 'ABCD1234-EFGH5678';
        $admin = $this->centralAdmin([
            'central_mfa_secret' => $secret,
            'central_mfa_recovery_codes' => [$totp->recoveryHash($recovery)],
            'central_mfa_confirmed_at' => now(),
        ]);

        $this->post(route('central.login.store'), [
            'email' => $admin->email,
            'password' => 'CentralStrongPass123!',
        ])->assertRedirect(route('central.mfa.challenge'));
        $this->post(route('central.mfa.challenge.store'), ['code' => $recovery])
            ->assertRedirect(route('central.dashboard'));

        $this->assertSame([], $admin->fresh()->central_mfa_recovery_codes);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.auth.mfa_verified',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_admin_can_disable_mfa_with_password_and_fresh_totp(): void
    {
        $totp = app(TotpAuthenticator::class);
        $secret = $totp->generateSecret();
        $admin = $this->centralAdmin([
            'central_mfa_secret' => $secret,
            'central_mfa_recovery_codes' => [],
            'central_mfa_confirmed_at' => now(),
        ]);
        $code = $totp->codeAt($secret, intdiv(time(), 30));

        $this->actingAs($admin)->delete(route('central.security.mfa.disable'), [
            'password' => 'CentralStrongPass123!',
            'code' => $code,
        ])->assertRedirect(route('central.security.mfa'));

        $this->assertFalse($admin->fresh()->hasCentralMfa());
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.auth.mfa_disabled',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    private function centralAdmin(array $attributes = []): User
    {
        $admin = User::factory()->create([
            'password' => 'CentralStrongPass123!',
        ]);
        $admin->forceFill([
            'is_central_admin' => true,
            'central_role' => 'super_admin',
            'status' => 'active',
            ...$attributes,
        ])->save();

        return $admin;
    }
}
