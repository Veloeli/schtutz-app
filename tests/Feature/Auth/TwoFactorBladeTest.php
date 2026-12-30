<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorBladeTest extends TestCase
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

    private function confirmTwoFactor(User $user): User
    {
        $code = (string) (new Google2FA())->getCurrentOtp(
            decrypt($user->two_factor_secret)
        );

        $this->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', [
                'code' => $code,
            ])
            ->assertSessionHasNoErrors();

        return $user->fresh();
    }

    // --------------------------------------------------
    // Disabled
    // --------------------------------------------------

    public function test_disabled_two_factor_shows_enable_button(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Two-Factor Authentication')
            ->assertSee('Enable Two-Factor Authentication')
            ->assertSee('id="enableTwoFactorForm"', false)
            ->assertSee('id="enableTwoFactorButton"', false)
            ->assertDontSee('Confirm Two-Factor Authentication')
            ->assertDontSee('id="disableTwoFactorForm"', false)
            ->assertDontSee('Show Recovery Codes')
            ->assertDontSee('id="cancelTwoFactorForm"', false);
    }

    // --------------------------------------------------
    // Pending confirmation
    // --------------------------------------------------

    public function test_pending_two_factor_shows_qr_and_confirmation_form(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('setup is pending confirmation')
            ->assertSee('Scan this QR code')
            ->assertSee('<svg', false)
            ->assertSee('name="code"', false)
            ->assertSee('pattern="[0-9]{6}"', false)
            ->assertSee('Confirm Two-Factor Authentication')
            ->assertDontSee('Enable Two-Factor Authentication')
            ->assertDontSee('id="disableTwoFactorForm"', false)
            ->assertDontSee('Show Recovery Codes')
            ->assertSee('Cancel 2FA Setup')
            ->assertSee('id="cancelTwoFactorForm"', false)
            ->assertSee('id="cancelTwoFactorButton"', false);
    }

    // --------------------------------------------------
    // Enabled
    // --------------------------------------------------

    public function test_enabled_two_factor_shows_management_controls(): void
    {
        $user = $this->createUser();
        $user = $this->enableTwoFactor($user);
        $user = $this->confirmTwoFactor($user);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Two-factor authentication is enabled')
            ->assertSee('Show Recovery Codes')
            ->assertSee('Disable Two-Factor Authentication')
            ->assertSee('id="disableTwoFactorForm"', false)
            ->assertSee('data-bs-target="#disableTwoFactorModal"', false)
            ->assertDontSee('Enable Two-Factor Authentication')
            ->assertDontSee('Confirm Two-Factor Authentication')
            ->assertDontSee('id="cancelTwoFactorForm"', false);
    }

    // --------------------------------------------------
    // Form routes
    // --------------------------------------------------

    public function test_two_factor_forms_use_correct_routes(): void
    {
        $user = $this->createUser();

        // Disabled state
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertSee(
                'action="' . route('two-factor.enable') . '"',
                false
            );

        // Pending state
        $user = $this->enableTwoFactor($user);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertSee(
                'action="' . route('two-factor.confirm') . '"',
                false
            );

        // Enabled state
        $user = $this->confirmTwoFactor($user);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertSee(
                'action="' . route('two-factor.disable') . '"',
                false
            );
    }
}