<?php

namespace Tests\Feature\Securities;

use App\Models\Quote;
use App\Models\Security;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuoteImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_form_can_be_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('quotes.import'))
            ->assertOk()
            ->assertViewIs('quotes.import');
    }

    public function test_import_requires_security_or_fixed_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('quotes.import'))
            ->post(route('quotes.import.process'), [
                'raw' => "UBSG\t38.28",
                'import_locale' => 'de_CH',
            ])
            ->assertRedirect(route('quotes.import'))
            ->assertSessionHasErrors([
                'selection' => 'Please select a security or a fixed date before importing.',
            ]);

        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_imports_quotes_for_selected_date(): void
    {
        $user = User::factory()->create();

        $security = Security::factory()->create([
            'user_id' => $user->id,
            'ticker' => 'UBSG',
        ]);

        $this->actingAs($user)
            ->from(route('quotes.import'))
            ->post(route('quotes.import.process'), [
                'fixed_date' => '2026-12-31',
                'import_locale' => 'de_CH',
                'raw' => "UBSG\t38.28",
            ])
            ->assertRedirect(route('quotes.import'))
            ->assertSessionHas('success', '1 quotes imported.');

        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => 38.28,
        ]);
    }

    public function test_imports_quotes_for_selected_security(): void
    {
        $user = User::factory()->create();

        $security = Security::factory()->create();

        $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'security_id' => $security->id,
                'import_locale' => 'de_CH',
                'raw' => "2026-12-30\t100.50\n2026-12-31\t101.75",
            ])
            ->assertSessionHas('success', '2 quotes imported.');

        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-30',
            'price' => 100.50,
        ]);

        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => 101.75,
        ]);
    }

    #[DataProvider('numberFormatProvider')]
    public function test_imports_locale_specific_prices(
        string $locale,
        string $input,
        float $expected
    ): void {
        $user = User::factory()->create();

        $security = Security::factory()->create([
            'user_id' => $user->id,
            'ticker' => 'TEST',
        ]);

        $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'fixed_date' => '2026-12-31',
                'import_locale' => $locale,
                'raw' => "TEST\t{$input}",
            ])
            ->assertSessionHas('success', '1 quotes imported.');

        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => $expected,
        ]);

        $this->assertSame(
            $locale,
            $user->fresh()->import_locale
        );
    }

    public static function numberFormatProvider(): array
    {
        return [
            'Swiss thousands separator' => [
                'de_CH', '2’942.81', 2942.81,
            ],
            'Swiss decimal precision' => [
                'de_CH', '0.921715', 0.921715,
            ],
            'German number format' => [
                'de_DE', '2.942,81', 2942.81,
            ],
            'US number format' => [
                'en_US', '2,942.81', 2942.81,
            ],
            'French number format' => [
                'fr_FR', "2\u{202F}942,81", 2942.81,
            ],
            'Integer price' => [
                'de_CH', '237', 237.0,
            ],
            'Swiss French number format' => [
                'fr_CH', "2\u{202F}942,81", 2942.81,
            ],

            'Swiss Italian number format' => [
                'it_CH', '2’942.81', 2942.81,
            ],

            'Italian number format' => [
                'it_IT', '2.942,81', 2942.81,
            ],

            'UK number format' => [
                'en_GB', '2,942.81', 2942.81,
            ],
        ];
    }

    public function test_import_updates_existing_quote(): void
    {
        $user = User::factory()->create();

        $security = Security::factory()->create([
            'user_id' => $user->id,
        ]);

        Quote::factory()->create([
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => 100.00,
        ]);

        $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'security_id' => $security->id,
                'import_locale' => 'de_CH',
                'raw' => "2026-12-31\t150.00",
            ])
            ->assertSessionHas('success', '1 quotes imported.');

        $this->assertDatabaseCount('quotes', 1);

        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => 150.00,
        ]);
    }

    public function test_import_skips_unknown_security(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'fixed_date' => '2026-12-31',
                'import_locale' => 'de_CH',
                'raw' => "UNKNOWN\t125.50",
            ]);

        $response->assertSessionHasErrors('raw');

        $errors = session('errors')->get('raw');

        $this->assertContains(
            '0 quotes imported. 1 rows failed.',
            $errors
        );

        $this->assertContains(
            "Row 1: Unknown security 'UNKNOWN'.",
            $errors
        );

        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_import_skips_invalid_price(): void
    {
        $user = User::factory()->create();

        Security::factory()->create([
            'user_id' => $user->id,
            'ticker' => 'TEST',
        ]);

        $response = $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'fixed_date' => '2026-12-31',
                'import_locale' => 'de_CH',
                'raw' => "TEST\tinvalid",
            ]);

        $response->assertSessionHasErrors('raw');

        $errors = session('errors')->get('raw');

        $this->assertContains(
            '0 quotes imported. 1 rows failed.',
            $errors
        );

        $this->assertContains(
            "Row 1: Invalid price 'invalid'.",
            $errors
        );

        $this->assertDatabaseCount('quotes', 0);
    }
    
    public function test_import_reports_skipped_row_numbers_and_reasons(): void
    {
        $user = User::factory()->create();

        $security = Security::factory()->create([
            'user_id' => $user->id,
            'ticker' => 'TEST',
        ]);

        $response = $this->actingAs($user)
            ->post(route('quotes.import.process'), [
                'fixed_date' => '2026-12-31',
                'import_locale' => 'de_CH',
                'raw' => "TEST\t100.50\nUNKNOWN\t200\nTEST\tinvalid",
            ]);

        // Partial import must report errors.
        

        // Verify the individual error messages.
        $errors = session('errors')->get('raw');

        $this->assertContains(
            '1 quotes imported. 2 rows failed.',
            $errors
        );

        $this->assertContains(
            "Row 2: Unknown security 'UNKNOWN'.",
            $errors
        );

        $this->assertContains(
            "Row 3: Invalid price 'invalid'.",
            $errors
        );

        // The valid quote must still be imported.
        $this->assertDatabaseHas('quotes', [
            'security_id' => $security->id,
            'quote_date' => '2026-12-31',
            'price' => 100.50,
        ]);

        // Invalid rows must not create quotes.
        $this->assertDatabaseCount('quotes', 1);
    }
}