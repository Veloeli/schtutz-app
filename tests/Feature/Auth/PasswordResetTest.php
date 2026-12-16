<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Notifications\ResetPassword;
use PHPUnit\Framework\Attributes\Test;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function password_reset_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'status',
            __(Password::RESET_LINK_SENT)
        );

        Notification::assertSentTo(
            $user,
            ResetPassword::class
        );
    }

    #[Test]
    public function password_reset_requires_existing_email(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'unknown@example.com',
        ]);

        $response->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    #[Test]
    public function password_reset_form_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $token = Password::createToken($user);

        $response = $this->get(
            route('password.reset', ['token' => $token])
            . '?email=' . urlencode($user->email)
        );

        $response->assertOk();

        $response->assertSee('password');
    }

    #[Test]
    public function password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class
        );

        $notification = Notification::sent(
            $user,
            ResetPassword::class
        )->first();

        $token = $notification->token;

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('login'));

        $this->assertTrue(
            Hash::check('new-password123', $user->fresh()->password)
        );

        $this->assertFalse(
            Hash::check('old-password', $user->fresh()->password)
        );
    }

    #[Test]
    public function password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertTrue(
            Hash::check('old-password', $user->fresh()->password)
        );
    }

    #[Test]
    public function user_can_login_with_new_password_after_reset(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'new-password123',
        ]);

        $this->assertAuthenticatedAs($user);

        $response->assertRedirect('/');
    }
}