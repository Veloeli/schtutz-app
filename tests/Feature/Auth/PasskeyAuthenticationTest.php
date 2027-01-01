<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class PasskeyAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_request_passkey_login_options(): void
    {
        $response = $this->getJson('/passkeys/login/options');

        $response->assertOk();

        $response->assertJsonStructure([
            'options' => [
                'challenge',
                'timeout',
                'rpId',
                'allowCredentials',
                'userVerification',
            ],
        ]);

        $this->assertNotEmpty(
            $response->json('options.challenge')
        );

        $this->assertSame(
            'required',
            $response->json('options.userVerification')
        );

        $this->assertGuest();
    }


    public function test_authenticated_user_cannot_request_guest_login_options(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/passkeys/login/options');

        $this->assertContains(
            $response->status(),
            [302, 401, 403]
        );
    }

    public function test_empty_passkey_login_request_is_rejected(): void
    {
        $response = $this->postJson('/passkeys/login', []);

        $this->assertContains(
            $response->status(),
            [400, 422]
        );

        $this->assertGuest();
    }

    public function test_malformed_passkey_login_request_is_rejected(): void
    {
        $this->getJson('/passkeys/login/options')
            ->assertOk();

        $response = $this->postJson('/passkeys/login', [
            'id' => 'invalid',
            'rawId' => 'invalid',
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => 'invalid',
                'authenticatorData' => 'invalid',
                'signature' => 'invalid',
            ],
        ]);

        $this->assertContains(
            $response->status(),
            [400, 401, 422]
        );

        $this->assertGuest();
    }

    public function test_failed_passkey_login_does_not_authenticate_user(): void
    {
        User::factory()->create();

        $this->getJson('/passkeys/login/options');

        $this->postJson('/passkeys/login', [
            'id' => 'nonexistent-credential',
            'rawId' => 'nonexistent-credential',
            'type' => 'public-key',
            'response' => [],
        ]);

        $this->assertGuest();
    }
    
    public function test_passkey_login_generates_unique_challenges(): void
    {
        // First challenge
        $firstResponse = $this->getJson('/passkeys/login/options');

        $firstResponse->assertOk();

        $firstChallenge = $firstResponse->json('options.challenge');

        // Second challenge
        $secondResponse = $this->getJson('/passkeys/login/options');

        $secondResponse->assertOk();

        $secondChallenge = $secondResponse->json('options.challenge');

        // Both challenges must exist
        $this->assertNotEmpty($firstChallenge);
        $this->assertNotEmpty($secondChallenge);

        // Each request must generate a different challenge
        $this->assertNotSame(
            $firstChallenge,
            $secondChallenge,
            'Passkey login challenges must be unique.'
        );

        // Requesting challenges must not authenticate the user
        $this->assertGuest();
    }
    
    public function test_passkey_login_without_challenge_is_rejected(): void
    {
        // Do NOT request /passkeys/login/options first.

        $response = $this->postJson('/passkeys/login', [
            'id' => 'nonexistent-credential',
            'rawId' => 'nonexistent-credential',
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => 'invalid',
                'authenticatorData' => 'invalid',
                'signature' => 'invalid',
            ],
        ]);

        // Authentication must be rejected.
        $this->assertContains(
            $response->status(),
            [400, 401, 422]
        );

        // The user must remain unauthenticated.
        $this->assertGuest();
    }    

    public function test_passkey_login_routes_are_registered(): void
    {
        $this->assertTrue(
            Route::has('passkey.login-options')
        );

        $this->assertTrue(
            Route::has('passkey.login')
        );

        $this->assertSame(
            url('/passkeys/login/options'),
            route('passkey.login-options')
        );

        $this->assertSame(
            url('/passkeys/login'),
            route('passkey.login')
        );
    }
    
    public function test_login_page_displays_both_authentication_methods(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $response->assertSee('Sign in to Schtutz');

        // Passkey login
        $response->assertSee('id="passkeyLoginButton"', false);
        $response->assertSee('Sign in with passkey');

        // Password login
        $response->assertSee('id="email"', false);
        $response->assertSee('id="password"', false);
        $response->assertSee('Sign in with password');

        $this->assertGuest();
    }    

    public function test_login_page_contains_passkey_javascript_integration(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $response->assertSee(
            "document.getElementById('passkeyLoginButton')",
            false
        );

        $response->assertSee(
            'window.Passkeys.verify(',
            false
        );

        $response->assertSee(
            'remember: remember',
            false
        );
    }

    public function test_login_page_contains_passkey_error_container(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $response->assertSee(
            'id="passkeyLoginError"',
            false
        );

        $response->assertSee(
            'Passkey authentication failed. Please try again.'
        );
    }
    
    public function test_password_login_form_remains_available(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $response->assertSee(
            'action="' . route('login.store') . '"',
            false
        );

        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="remember"', false);

        $response->assertSee('Sign in with password');
    }    
    
    public function test_login_page_preserves_account_recovery_links(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $response->assertSee(
            'href="' . route('password.request') . '"',
            false
        );

        $response->assertSee(
            'href="' . route('register') . '"',
            false
        );
    }    
}
