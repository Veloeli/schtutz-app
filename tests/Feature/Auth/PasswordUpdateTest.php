<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function user_can_update_password_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/password/change')
            ->put(route('user-password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/password/change');
        $response->assertSessionHas('status', 'password-updated');

        $this->assertTrue(
            Hash::check('new-password', $user->fresh()->password)
        );
    }

    #[Test]
    public function update_fails_if_current_password_is_wrong(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/password/change')
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertRedirect('/password/change');

        $response->assertSessionHasErrors(
            ['current_password'],
            null,
            'updatePassword'
        );

        $this->assertTrue(
            Hash::check('old-password', $user->fresh()->password)
        );
    }

    #[Test]
    public function update_fails_if_password_confirmation_does_not_match(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/password/change')
            ->put(route('user-password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ]);

        $response->assertRedirect('/password/change');

        $response->assertSessionHasErrors(
            ['password'],
            null,
            'updatePassword'
        );

        $this->assertTrue(
            Hash::check('old-password', $user->fresh()->password)
        );
    }

    #[Test]
    public function guests_cannot_update_password(): void
    {
        $response = $this->put(route('user-password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->assertGuest();

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function update_fails_if_new_password_is_too_short(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/password/change')
            ->put(route('user-password.update'), [
                'current_password' => 'old-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $response->assertRedirect('/password/change');

        $response->assertSessionHasErrors(
            ['password'],
            null,
            'updatePassword'
        );

        $this->assertTrue(
            Hash::check('old-password', $user->fresh()->password)
        );
    }
}