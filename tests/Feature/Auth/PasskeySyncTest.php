<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PasskeySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_sets_passkey_sync_flag(): void
    {
        $user = User::factory()->create();

        // Dispatch the same event Laravel emits after login.
        event(new Login('web', $user, false));

        $this->assertTrue(
            session('passkey_sync_pending')
        );
    }

    public function test_authenticated_page_renders_pending_sync_flag(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession([
                'passkey_sync_pending' => true,
            ])
            ->get(route('quotes.index'));

        $response->assertOk();

        $response->assertSee(
            'window.schtutzPasskeySyncPending = true;',
            false
        );
    }

    public function test_sync_flag_is_consumed_after_rendering(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'passkey_sync_pending' => true,
            ])
            ->get(route('quotes.index'))
            ->assertSee(
                'window.schtutzPasskeySyncPending = true;',
                false
            );

        // The next page must not trigger synchronization again.
        $this->get(route('quotes.index'))
            ->assertDontSee(
                'window.schtutzPasskeySyncPending = true;',
                false
            );
    }

    public function test_guest_does_not_receive_sync_flag(): void
    {
        $response = $this->withSession([
            'passkey_sync_pending' => true,
        ])->get(route('login'));

        $response->assertOk();

        $response->assertDontSee(
            'window.schtutzPasskeySyncPending = true;',
            false
        );
    }

    public function test_normal_authenticated_page_does_not_trigger_sync(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertDontSee(
                'window.schtutzPasskeySyncPending = true;',
                false
            );
    }
}