<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'TestPassword123!';

    private function createUser(): User
    {
        return User::factory()->create([
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    private function confirmPassword(User $user): void
    {
        $this->actingAs($user)
            ->post('/user/confirm-password', [
                'password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();
    }

    private function enableTwoFactor(User $user): User
    {
        $this->confirmPassword($user);

        $this->actingAs($user)
            ->post('/user/two-factor-authentication')
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        return $user->fresh();
    }

    private function generateCode(User $user, int $offset = 0): string
    {
        $secret = decrypt($user->two_factor_secret);

        $google2fa = new Google2FA();

        $timestamp = time() + $offset;

        return (string) $google2fa->oathTotp(
            $secret,
            (int) floor($timestamp / 30)
        );
    }

    private function confirmTwoFactor(User $user): User
    {
        $this->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', [
                'code' => $this->generateCode($user),
            ])
            ->assertSessionHasNoErrors();

        return $user->fresh();
    }

    private function loginWithPassword(User $user): void
    {
        auth()->logout();

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);
    }

    // --------------------------------------------------
    // Activation
    // --------------------------------------------------

    public function test_two_factor_can_be_enabled(): void
    {
        $user = $this->createUser();

        $user = $this->enableTwoFactor($user);

        $this->assertNotNull($user->two_factor_secret);
        $this->assertNotNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    public function test_guest_cannot_enable_two_factor(): void
    {
        $this->post('/user/two-factor-authentication')
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_two_factor_requires_password_confirmation(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post('/user/two-factor-authentication')
            ->assertRedirect();

        $this->assertNull(
            $user->fresh()->two_factor_secret
        );
    }

    public function test_two_factor_can_be_confirmed(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);

        $user = $this->confirmTwoFactor($user);

        $this->assertNotNull(
            $user->two_factor_confirmed_at
        );
    }

    public function test_invalid_confirmation_code_is_rejected(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);

        $this->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', [
                'code' => 'invalid',
            ])
            ->assertSessionHasErrors();

        $this->assertNull(
            $user->fresh()->two_factor_confirmed_at
        );
    }

    // --------------------------------------------------
    // Login
    // --------------------------------------------------

    public function test_login_without_two_factor_succeeds(): void
    {
        $user = $this->createUser();

        $this->loginWithPassword($user);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_two_factor_requires_challenge(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $this->loginWithPassword($user);

        $this->assertGuest();

        $this->get('/two-factor-challenge')
            ->assertOk();
    }

    public function test_valid_two_factor_code_allows_login(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $this->loginWithPassword($user);

        // Einen neuen TOTP-Code für das nächste Zeitfenster erzeugen
        $code = $this->generateCode($user, 30);

        $this->post('/two-factor-challenge', [
            'code' => $code,
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_two_factor_code_is_rejected(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $this->loginWithPassword($user);

        $this->post('/two-factor-challenge', [
            'code' => 'invalid',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    // --------------------------------------------------
    // Recovery Codes
    // --------------------------------------------------

    public function test_valid_recovery_code_allows_login(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $codes = json_decode(
            decrypt($user->two_factor_recovery_codes),
            true
        );

        $recoveryCode = $codes[0];

        $this->loginWithPassword($user);

        $this->post('/two-factor-challenge', [
            'recovery_code' => $recoveryCode,
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $remainingCodes = json_decode(
            decrypt($user->fresh()->two_factor_recovery_codes),
            true
        );

        $this->assertNotContains(
            $recoveryCode,
            $remainingCodes
        );
    }

    public function test_recovery_code_cannot_be_reused(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $codes = json_decode(
            decrypt($user->two_factor_recovery_codes),
            true
        );

        $recoveryCode = $codes[0];

        $this->loginWithPassword($user);

        $this->post('/two-factor-challenge', [
            'recovery_code' => $recoveryCode,
        ]);

        $this->assertAuthenticatedAs($user);

        $this->loginWithPassword($user);

        $this->post('/two-factor-challenge', [
            'recovery_code' => $recoveryCode,
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    // --------------------------------------------------
    // Deactivation
    // --------------------------------------------------

    public function test_two_factor_can_be_disabled(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $this->confirmPassword($user);

        $this->actingAs($user)
            ->delete('/user/two-factor-authentication')
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    
        $user = $user->fresh();

        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    public function test_guest_cannot_disable_two_factor(): void
    {
        $this->delete('/user/two-factor-authentication')
            ->assertRedirect();

        $this->assertGuest();
    }

    // --------------------------------------------------
    // Security
    // --------------------------------------------------

    public function test_challenge_without_login_is_rejected(): void
    {
        $this->post('/two-factor-challenge', [
            'code' => '123456',
        ]);

        $this->assertGuest();
    }

    public function test_protected_route_requires_completed_two_factor_challenge(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        // Enter the correct password, triggering the 2FA challenge
        $this->loginWithPassword($user);

        // Password accepted, but user is not authenticated yet
        $this->assertGuest();

        // Attempt to bypass the challenge
        $this->get('/securities')
            ->assertRedirect('/login');

        // User must still be unauthenticated
        $this->assertGuest();
    }
    
    public function test_regenerating_recovery_codes_invalidates_old_codes(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        // Save the original recovery codes
        $oldCodes = json_decode(
            decrypt($user->two_factor_recovery_codes),
            true
        );

        $this->assertNotEmpty($oldCodes);

        // Regenerate recovery codes
        $this->confirmPassword($user);

        $this->actingAs($user)
            ->post('/user/two-factor-recovery-codes')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Retrieve the new codes
        $user = $user->fresh();

        $newCodes = json_decode(
            decrypt($user->two_factor_recovery_codes),
            true
        );

        $this->assertNotEmpty($newCodes);

        // Old and new codes must differ
        $this->assertEmpty(
            array_intersect($oldCodes, $newCodes)
        );

        // 2FA must remain enabled
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNotNull($user->two_factor_confirmed_at);

        // Start a new login
        $this->loginWithPassword($user);

        $this->assertGuest();

        // An old recovery code must be rejected
        $this->post('/two-factor-challenge', [
            'recovery_code' => $oldCodes[0],
        ])->assertSessionHasErrors();

        $this->assertGuest();

        // A new recovery code must be accepted
        $this->post('/two-factor-challenge', [
            'recovery_code' => $newCodes[0],
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_after_disabling_two_factor_does_not_require_challenge(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        // Verify that 2FA is active
        $this->assertNotNull($user->two_factor_confirmed_at);

        // Disable 2FA
        $this->confirmPassword($user);

        $this->actingAs($user)
            ->delete('/user/two-factor-authentication')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Verify that 2FA credentials were removed
        $user = $user->fresh();

        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);

        // Log out and log in again
        $this->loginWithPassword($user);

        // Authentication must succeed without a 2FA challenge
        $this->assertAuthenticatedAs($user);
    }

    // --------------------------------------------------
    // Incomplete Setup
    // --------------------------------------------------

    public function test_unconfirmed_two_factor_does_not_block_login(): void
    {
        $user = $this->createUser();

        // Start 2FA setup, but do not confirm it
        $user = $this->enableTwoFactor($user);

        // Setup exists but is not confirmed
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNotNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);

        // Log out and log in again
        $this->loginWithPassword($user);

        // Login must succeed without a 2FA challenge
        $this->assertAuthenticatedAs($user);

        // Incomplete setup must remain unconfirmed
        $this->assertNull(
            $user->fresh()->two_factor_confirmed_at
        );
    }    
    
    public function test_unconfirmed_two_factor_setup_can_be_cancelled(): void
    {
        $user = $this->createUser();

        // Start 2FA setup without confirming it
        $user = $this->enableTwoFactor($user);

        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        // Cancel the incomplete setup
        $this->confirmPassword($user);

        $this->actingAs($user)
            ->delete('/user/two-factor-authentication')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Verify that the incomplete setup was removed
        $user = $user->fresh();

        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);

        // Normal login must still work
        $this->loginWithPassword($user);

        $this->assertAuthenticatedAs($user);
    }    
}