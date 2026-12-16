<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use PHPUnit\Framework\Attributes\Test;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Register');
    }

    #[Test]
    public function users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Karlheinz',
            'email' => 'karlheinz@elvetia.ch',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();

        $user = User::where('email', 'karlheinz@elvetia.ch')->first();

        $this->assertNotNull($user);

        $this->assertAuthenticatedAs($user);

        $this->assertFalse($user->hasVerifiedEmail());

        $response->assertRedirect(route('verification.notice'));

        Notification::assertSentTo(
            $user,
            VerifyEmail::class
        );
    }

    #[Test]
    public function registration_requires_valid_data(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $this->assertGuest();

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'name',
            'email',
            'password',
        ]);

        $this->assertDatabaseCount('users', 0);
    }
}
