<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Login');
    }

    #[Test]
    public function users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $response->assertRedirect('/');
    }

    #[Test]
    public function users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors('email');
    }
    
    #[Test]
    public function users_cannot_authenticate_with_unknown_email(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'unknown@example.com',
            'password' => 'secret123',
        ]);

        $this->assertGuest();

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors('email');
    }
    
    #[Test]
    public function unverified_users_can_login(): void
    {
        $user = User::factory()->unverified()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $response->assertRedirect('/');
    }    
}