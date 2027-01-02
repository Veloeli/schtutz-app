<?php

namespace Tests\Feature\Securities;

use App\Models\Quote;
use App\Models\Security;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Security $security;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        $this->security = Security::factory()->create([
            'user_id' => $this->user->id,
        ]);
    }

    private function createQuote(
        Security $security,
        string $date,
        float $price = 100.00
    ): Quote {
        return Quote::factory()->create([
            'security_id' => $security->id,
            'quote_date' => $date,
            'price' => $price,
        ]);
    }

    public function test_delete_filtered_route_is_registered(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('quotes.destroy-filtered')
        );
    }

    public function test_deletion_without_filters_is_rejected(): void
    {
        $quote = $this->createQuote(
            $this->security,
            '2026-12-31'
        );

        $this->delete(route('quotes.destroy-filtered'))
            ->assertSessionHasErrors('filters');

        $this->assertDatabaseHas('quotes', [
            'id' => $quote->id,
        ]);
    }

    public function test_deletion_by_security_only_removes_matching_quotes(): void
    {
        $otherSecurity = Security::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $matching = $this->createQuote(
            $this->security,
            '2026-12-31'
        );

        $unmatched = $this->createQuote(
            $otherSecurity,
            '2026-12-31'
        );

        $this->delete(route('quotes.destroy-filtered'), [
            'security_id' => $this->security->id,
        ])
            ->assertRedirect(route('quotes.index'))
            ->assertSessionHas('success', '1 quotes deleted.');

        $this->assertDatabaseMissing('quotes', [
            'id' => $matching->id,
        ]);

        $this->assertDatabaseHas('quotes', [
            'id' => $unmatched->id,
        ]);
    }

    public function test_deletion_by_date_range_only_removes_matching_quotes(): void
    {
        $before = $this->createQuote(
            $this->security,
            '2026-12-01'
        );

        $inside = $this->createQuote(
            $this->security,
            '2026-12-15'
        );

        $after = $this->createQuote(
            $this->security,
            '2027-01-01'
        );

        $this->delete(route('quotes.destroy-filtered'), [
            'from_date' => '2026-12-10',
            'to_date' => '2026-12-20',
        ])
            ->assertSessionHas('success', '1 quotes deleted.');

        $this->assertDatabaseHas('quotes', ['id' => $before->id]);
        $this->assertDatabaseMissing('quotes', ['id' => $inside->id]);
        $this->assertDatabaseHas('quotes', ['id' => $after->id]);
    }

    public function test_combined_filters_only_delete_intersection(): void
    {
        $otherSecurity = Security::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $matching = $this->createQuote(
            $this->security,
            '2026-12-15'
        );

        $wrongSecurity = $this->createQuote(
            $otherSecurity,
            '2026-12-15'
        );

        $wrongDate = $this->createQuote(
            $this->security,
            '2026-11-15'
        );

        $this->delete(route('quotes.destroy-filtered'), [
            'security_id' => $this->security->id,
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-31',
        ])
            ->assertSessionHas('success', '1 quotes deleted.');

        $this->assertDatabaseMissing('quotes', ['id' => $matching->id]);
        $this->assertDatabaseHas('quotes', ['id' => $wrongSecurity->id]);
        $this->assertDatabaseHas('quotes', ['id' => $wrongDate->id]);
    }

    public function test_deletion_respects_global_visibility_scope(): void
    {
        $otherUser = User::factory()->create();

        $otherSecurity = Security::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $ownQuote = $this->createQuote(
            $this->security,
            '2026-12-31'
        );

        $otherQuote = $this->createQuote(
            $otherSecurity,
            '2026-12-31'
        );

        $this->delete(route('quotes.destroy-filtered'), [
            'from_date' => '2026-12-31',
            'to_date' => '2026-12-31',
        ])
            ->assertSessionHas('success', '1 quotes deleted.');

        $this->assertDatabaseMissing('quotes', [
            'id' => $ownQuote->id,
        ]);

        $this->assertDatabaseHas('quotes', [
            'id' => $otherQuote->id,
        ]);
    }

    public function test_deletion_includes_quotes_on_other_pages(): void
    {
        foreach (range(1, 55) as $day) {
            $date = now()
                ->subDays($day)
                ->format('Y-m-d');

            $this->createQuote(
                $this->security,
                $date
            );
        }

        $this->delete(route('quotes.destroy-filtered'), [
            'security_id' => $this->security->id,
        ])
            ->assertSessionHas('success', '55 quotes deleted.');

        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_delete_action_is_disabled_without_filters(): void
    {
        $this->createQuote(
            $this->security,
            '2026-12-31'
        );

        $response = $this->get(route('quotes.index'));

        $response->assertOk();

        $response->assertSee(
            'Delete filtered quotes...',
        );

        $response->assertSee(
            'disabled',
            false
        );
    }

    public function test_delete_action_shows_matching_count(): void
    {
        $this->createQuote(
            $this->security,
            '2026-12-30'
        );

        $this->createQuote(
            $this->security,
            '2026-12-31'
        );

        $response = $this->get(route('quotes.index', [
            'security_id' => $this->security->id,
        ]));

        $response->assertOk();

        $response->assertSee(
            'Delete 2 filtered quotes...',
        );
    }
}