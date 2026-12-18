<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Events\Verified;
use PHPUnit\Framework\Attributes\Test;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function unverified_users_can_see_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('verification.notice'));

        $response->assertOk();
    }

    #[Test]
    public function guests_cannot_access_verification_notice(): void
    {
        $response = $this->get(route('verification.notice'));

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function unverified_users_cannot_access_documents(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('documents.index'));

        $response->assertRedirect(route('verification.notice'));
    }

    #[Test]
    public function verified_users_can_access_documents(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('documents.index'));

        $response->assertOk();
    }

    #[Test]
    public function welcome_page_is_accessible_without_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this
            ->actingAs($user)
            ->get('/');

        $response->assertOk();
    }
    
    #[Test]
    public function email_can_be_verified(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->unverified()->create();

        $this->assertFalse($user->hasVerifiedEmail());

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this
            ->actingAs($user)
            ->get($verificationUrl);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Event::assertDispatched(Verified::class);

        $response->assertRedirect();
    }

    #[Test]
    public function email_cannot_be_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1('wrong@example.com'),
            ]
        );

        $response = $this
            ->actingAs($user)
            ->get($verificationUrl);

        $response->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function expired_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this
            ->actingAs($user)
            ->get($verificationUrl);

        $response->assertRedirect('/');

        $response->assertSessionHas(
            'error',
            'This confirmation link is no longer valid. Please request a new one.'
        );

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function unverified_users_can_resend_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $response->assertRedirect(route('verification.notice'));

        $response->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo(
            $user,
            VerifyEmail::class
        );

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function verified_users_do_not_receive_another_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('verification.send'));

        Notification::assertNothingSent();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $response->assertRedirect('/');
    }

    #[Test]
    public function guests_cannot_resend_verification_email(): void
    {
        Notification::fake();

        $response = $this->post(route('verification.send'));

        $response->assertRedirect(route('login'));

        Notification::assertNothingSent();
    }

    #[Test]
    public function verification_link_dispatches_verified_event_only_once(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        // First click: verify email
        $this->actingAs($user)->get($verificationUrl);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Event::assertDispatchedTimes(Verified::class, 1);

        // Second click: same verification link
        $this->actingAs($user)->get($verificationUrl);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // The event must still have been dispatched only once
        Event::assertDispatchedTimes(Verified::class, 1);
    }
}
