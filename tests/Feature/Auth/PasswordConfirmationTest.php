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
}