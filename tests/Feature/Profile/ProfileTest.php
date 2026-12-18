<?php

namespace Tests\Feature\Profile;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Support\Facades\Notification;
use App\Notifications\VerifyPendingEmail;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    #[Test]
    public function profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'freeze_after' => 2,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame(2, $user->freeze_after);

        $this->assertSame($originalEmail, $user->email);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
        $this->assertNull($user->pending_email);
    }

    #[Test]
    public function email_verification_status_is_unchanged_when_email_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'freeze_after' => 3,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    #[Test]
    public function email_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'new@elvetia.ch',
                'freeze_after' => 2,
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHasErrors('current_password');

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
    }

    #[Test]
    public function guests_cannot_update_profile(): void
    {
        $response = $this->patch('/profile', [
            'name' => 'Unauthorized',
            'email' => 'test@elvetia.ch',
            'freeze_after' => 2,
        ]);

        $this->assertGuest();

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function user_can_resend_pending_email_confirmation(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'pending_email' => 'new@elvetia.ch',
        ]);

        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.resend'));

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'email-change-resent');

        Notification::assertSentOnDemand(
            VerifyPendingEmail::class,
            function ($notification, $channels, $notifiable) use ($user) {
                return $notifiable->routes['mail'] === $user->pending_email;
            }
        );

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('new@elvetia.ch', $user->pending_email);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
    }
    
    #[Test]
    public function user_cannot_resend_without_pending_email_change(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'pending_email' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.resend'));

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('error');

        Notification::assertNothingSent();
    }    
}
