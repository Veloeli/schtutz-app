<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use App\Notifications\VerifyPendingEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_EMAIL = 'new@elvetia.ch';

    /**
     * Create a user with a known password.
     */
    private function createUser(): User
    {
        return User::factory()->create([
            'password' => Hash::make('secret123'),
            'pending_email' => null,
            'pending_email_token' => null,
        ]);
    }

    /**
     * Set a pending email address with a unique change token.
     */
    private function setPendingEmail(
        User $user,
        string $email = self::NEW_EMAIL
    ): void {
        $user->pending_email = $email;
        $user->pending_email_token = Str::random(64);
        $user->save();
    }

    /**
     * Create a signed email confirmation URL.
     */
    private function verificationUrl(
        User $user,
        ?string $email = null,
        int $minutes = 60
    ): string {
        return URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addMinutes($minutes),
            [
                'id' => $user->id,
                'hash' => sha1($email ?? $user->pending_email),
                'change' => $user->pending_email_token,
            ]
        );
    }

    /**
     * Request an email address change.
     */
    private function requestEmailChange(
        User $user,
        string $newEmail = self::NEW_EMAIL,
        ?string $password = 'secret123',
        bool $passwordConfirmed = true
    ) {
        $this->actingAs($user);

        if ($passwordConfirmed) {
            $this->withSession([
                'auth.password_confirmed_at' => time(),
            ]);
        } else {
            $this->withSession([
                'auth.password_confirmed_at' => null,
            ]);
        }

        return $this
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $newEmail,
                'current_password' => $password,
                'preferred_root_id' => null,
                'freeze_after' => 12,
            ]);
    }

    #[Test]
    public function user_can_request_email_change(): void
    {
        Notification::fake();

        $user = $this->createUser();

        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this->requestEmailChange($user);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);

        $this->assertEquals(
            $originalVerifiedAt,
            $user->email_verified_at
        );

        $this->assertNotNull($user->pending_email_token);
        $this->assertSame(64, strlen($user->pending_email_token));

        Notification::assertSentOnDemand(
            VerifyPendingEmail::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routes['mail'] === self::NEW_EMAIL;
            }
        );
    }

    #[Test]
    public function test_email_change_requires_recent_password_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'original@elvetia.ch',
        ]);

        $originalEmail = $user->email;

        $response = $this->requestEmailChange(
            $user,
            passwordConfirmed: false
        );

        $response->assertRedirect('/user/confirm-password');
        $response->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
    }

    #[Test]
    public function test_email_change_rejects_expired_password_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'original@elvetia.ch',
        ]);

        $originalEmail = $user->email;

        $this->actingAs($user)
            ->withSession([
                'auth.password_confirmed_at' =>
                    time() - config('auth.password_timeout', 10800) - 1,
            ]);

        $response = $this
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => self::NEW_EMAIL,
                'preferred_root_id' => null,
                'freeze_after' => 12,
            ]);

        $response->assertRedirect('/user/confirm-password');
        $response->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
    }

    #[Test]
    public function email_change_rejects_existing_email(): void
    {
        Notification::fake();

        $user = $this->createUser();
        $otherUser = User::factory()->create();

        $response = $this->requestEmailChange(
            $user,
            $otherUser->email
        );

        $response->assertSessionHasErrors('email');

        $user->refresh();

        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);

        Notification::assertNothingSent();
    }

    #[Test]
    public function valid_confirmation_link_changes_email(): void
    {
        $user = $this->createUser();

        $originalEmail = $user->email;

        $this->setPendingEmail($user);

        $url = $this->verificationUrl($user);

        $response = $this
            ->actingAs($user)
            ->get($url);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'email-changed');

        $user->refresh();

        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNotSame($originalEmail, $user->email);

        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->email_verified_at);
    }

    #[Test]
    public function invalid_email_hash_is_rejected(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalEmail = $user->email;

        // Valid signature, but incorrect email hash
        $url = $this->verificationUrl(
            $user,
            'wrong@elvetia.ch'
        );

        $response = $this
            ->actingAs($user)
            ->get($url);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link is no longer valid.'
            );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);
        $this->assertNotNull($user->pending_email_token);
    }

    #[Test]
    public function expired_confirmation_link_is_rejected(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalEmail = $user->email;
        $originalToken = $user->pending_email_token;

        // Link expired one minute ago
        $url = $this->verificationUrl(
            $user,
            null,
            -1
        );

        $response = $this
            ->actingAs($user)
            ->get($url);

        $response->assertRedirect(route('profile.edit'));

        $response->assertSessionHas(
            'error',
            'This confirmation link is no longer valid. Please request a new one.'
        );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);
        $this->assertSame($originalToken, $user->pending_email_token);
    }

    #[Test]
    public function cancelled_email_change_cannot_be_confirmed(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalEmail = $user->email;

        // Generate the link before cancellation
        $url = $this->verificationUrl($user);

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.email.cancel'));

        $response->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);

        // Attempt to use the old confirmation link
        $response = $this
            ->actingAs($user)
            ->get($url);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link has already been used or is no longer valid.'
            );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
    }

    #[Test]
    public function confirmation_link_cannot_be_used_twice(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $url = $this->verificationUrl($user);

        // First confirmation
        $response = $this
            ->actingAs($user)
            ->get($url);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'email-changed');

        $user->refresh();

        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);

        // Second confirmation with the same link
        $response = $this
            ->actingAs($user)
            ->get($url);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link has already been used or is no longer valid.'
            );

        $user->refresh();

        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
    }

    #[Test]
    public function previous_confirmation_link_cannot_confirm_new_request(): void
    {
        $user = $this->createUser();

        $originalEmail = $user->email;

        // First requested address
        $this->setPendingEmail($user, 'first@elvetia.ch');

        $oldToken = $user->pending_email_token;
        $oldUrl = $this->verificationUrl($user);

        // User requests a different address
        $this->setPendingEmail($user, 'second@elvetia.ch');

        $this->assertNotSame(
            $oldToken,
            $user->pending_email_token
        );

        // Old link must not confirm the new request
        $response = $this
            ->actingAs($user)
            ->get($oldUrl);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link is no longer valid.'
            );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('second@elvetia.ch', $user->pending_email);

        $this->assertNotSame(
            $oldToken,
            $user->pending_email_token
        );
    }

    #[Test]
    public function another_user_cannot_confirm_email_change(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $otherUser = User::factory()->create();

        $originalEmail = $user->email;

        $url = $this->verificationUrl($user);

        $response = $this
            ->actingAs($otherUser)
            ->get($url);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link cannot be used with the current account.'
            );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);
        $this->assertNotNull($user->pending_email_token);

        $this->assertNull($otherUser->fresh()->pending_email);
    }

    #[Test]
    public function guests_cannot_confirm_email_change(): void
    {
        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalEmail = $user->email;

        $url = $this->verificationUrl($user);

        $response = $this->get($url);

        $response->assertRedirect(route('login'));

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);
        $this->assertNotNull($user->pending_email_token);
    }

    #[Test]
    public function old_link_cannot_confirm_a_new_request_for_same_email(): void
    {
        $user = $this->createUser();

        $originalEmail = $user->email;

        // First request
        $this->setPendingEmail($user);

        $oldToken = $user->pending_email_token;
        $oldUrl = $this->verificationUrl($user);

        // Cancel the first request
        $this
            ->actingAs($user)
            ->delete(route('profile.email.cancel'));

        $user->refresh();

        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);

        // Request the same address again
        Notification::fake();

        $response = $this->requestEmailChange($user);

        $response->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame(self::NEW_EMAIL, $user->pending_email);
        $this->assertNotNull($user->pending_email_token);

        $this->assertNotSame(
            $oldToken,
            $user->pending_email_token
        );

        // Try the original confirmation link
        $response = $this
            ->actingAs($user)
            ->get($oldUrl);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(
                'error',
                'This confirmation link is no longer valid.'
            );

        $user->refresh();

        // The new request must remain untouched
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame(self::NEW_EMAIL, $user->pending_email);

        $this->assertNotSame(
            $oldToken,
            $user->pending_email_token
        );
    }

    #[Test]
    public function resending_confirmation_preserves_change_token(): void
    {
        Notification::fake();

        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalToken = $user->pending_email_token;

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.resend'));

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'email-change-resent');

        $this->assertSame(
            $originalToken,
            $user->fresh()->pending_email_token
        );

        Notification::assertSentOnDemand(
            VerifyPendingEmail::class
        );
    }

    #[Test]
    public function resending_confirmation_preserves_original_link(): void
    {
        Notification::fake();

        $user = $this->createUser();

        $this->setPendingEmail($user);

        $originalToken = $user->pending_email_token;
        $originalUrl = $this->verificationUrl($user);

        // Resend confirmation
        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.resend'));

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'email-change-resent');

        Notification::assertSentOnDemand(
            VerifyPendingEmail::class
        );

        // The token must remain unchanged
        $user->refresh();

        $this->assertSame(
            $originalToken,
            $user->pending_email_token
        );

        // The original link must still work
        $response = $this->get($originalUrl);

        $response
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'email-changed');

        $user->refresh();

        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
    }
}