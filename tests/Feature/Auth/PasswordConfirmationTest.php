<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;
    
    #[Test]
    public function password_confirmation_returns_json(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('password.confirm.store'), [
                'password' => 'secret123',
            ]);

        $response->assertOk();

        $response->assertJson([
            'confirmed' => true,
        ]);

        $this->assertNotNull(
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function password_confirmation_rejects_wrong_password_json(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('password.confirm.store'), [
                'password' => 'wrong-password',
            ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('password');

        $this->assertNull(
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function confirmation_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('password.confirm'));

        $response->assertOk();
    }

    #[Test]
    public function user_can_confirm_correct_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('password.confirm.store'), [
                'password' => 'secret123',
            ]);

        $response->assertSessionHasNoErrors();

        $this->assertNotNull(
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function user_cannot_confirm_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), [
                'password' => 'wrong-password',
            ]);

        $response->assertSessionHasErrors('password');

        $this->assertNull(
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function guests_cannot_confirm_password(): void
    {
        $response = $this->post(
            route('password.confirm.store'),
            [
                'password' => 'secret123',
            ]
        );

        $this->assertGuest();

        $response->assertRedirect(route('login'));
    }
    
    #[Test]
    public function password_confirmation_requires_password_json(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->postJson(route('password.confirm.store'), []);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('password');

        $this->assertNull(
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function successful_confirmation_refreshes_timestamp(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $oldTimestamp = time() - 3600;

        $response = $this
            ->actingAs($user)
            ->withSession([
                'auth.password_confirmed_at' => $oldTimestamp,
            ])
            ->postJson(route('password.confirm.store'), [
                'password' => 'secret123',
            ]);

        $response->assertOk();
        $response->assertJson(['confirmed' => true]);

        $this->assertGreaterThan(
            $oldTimestamp,
            session('auth.password_confirmed_at')
        );
    }

    #[Test]
    public function wrong_password_does_not_refresh_confirmation(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $oldTimestamp = time() - 3600;

        $response = $this
            ->actingAs($user)
            ->withSession([
                'auth.password_confirmed_at' => $oldTimestamp,
            ])
            ->postJson(route('password.confirm.store'), [
                'password' => 'wrong-password',
            ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('password');

        $this->assertSame(
            $oldTimestamp,
            session('auth.password_confirmed_at')
        );
    }
    
}