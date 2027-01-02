<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Security;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    public function index()
    {
        $securities = Security::orderBy('name')->get();

        $quotes = Quote::with('security')
            ->when(request('security_id'), fn($q) =>
                $q->where('security_id', request('security_id'))
            )
            ->when(request('from_date'), fn($q) =>
                $q->whereDate('quote_date', '>=', request('from_date'))
            )
            ->when(request('to_date'), fn($q) =>
                $q->whereDate('quote_date', '<=', request('to_date'))
            )
            ->orderBy('quote_date', 'desc')
            ->paginate(50);

        return view('quotes.index', compact('quotes', 'securities'));
    }

    public function showImportForm()
    {
        $securities = Security::orderBy('name')->get();

        return view('quotes.import', compact('securities'));
    }

    public function import(Request $request)
    {
        // Require either a security or a fixed date.
        if (!$request->filled('security_id') && !$request->filled('fixed_date')) {
            return back()
                ->withErrors([
                    'selection' => 'Please select a security or a fixed date before importing.',
                ])
                ->withInput();
        }

        $validated = $request->validate([
            'raw' => 'required|string',
            'security_id' => 'nullable|exists:securities,id',
            'fixed_date' => 'nullable|date',
            'import_locale' => 'required|in:de_CH,fr_CH,it_CH,de_DE,fr_FR,it_IT,en_GB,en_US',
        ], [
            'raw.required' => 'Please paste the spreadsheet data you want to import.',
        ]);

        // Save the selected locale to the user profile.
        $user = $request->user();

        $user->import_locale = $validated['import_locale'];
        $user->save();

        // Create the locale-specific number parser.
        $formatter = new \NumberFormatter(
            $validated['import_locale'],
            \NumberFormatter::DECIMAL
        );

        $lines = preg_split('/\r\n|\r|\n/', trim($validated['raw']));

        $imported = [];
        $skippedRows = [];

        foreach ($lines as $index => $line) {

            $rowNumber = $index + 1;

            // Split columns by tabs, preserving decimal commas.
            $cols = array_map(
                'trim',
                explode("\t", trim($line))
            );

            if (count($cols) < 2) {
                $skippedRows[] = "Row {$rowNumber}: Not enough columns.";
                continue;
            }

            $first = $cols[0];
            $last = $cols[count($cols) - 1];

            // Determine security and date.
            if ($request->filled('security_id')) {

                // First column contains a date.
                $securityId = $validated['security_id'];
                $date = parseDateSmart($first);

                if (!$date) {
                    $skippedRows[] = "Row {$rowNumber}: Invalid date '{$first}'.";
                    continue;
                }

            } elseif ($request->filled('fixed_date')) {

                // First column contains a security identifier.
                $date = $validated['fixed_date'];

                $security = Security::where('ticker', $first)
                    ->orWhere('isin', $first)
                    ->orWhere('identifier', $first)
                    ->first();

                if (!$security) {
                    $skippedRows[] = "Row {$rowNumber}: Unknown security '{$first}'.";
                    continue;
                }

                $securityId = $security->id;

            } else {
                $skippedRows[] = "Row {$rowNumber}: Missing security or date.";
                continue;
            }

            // Parse the price using the selected locale.
            $priceText = trim($last);

            if (!mb_check_encoding($priceText, 'UTF-8')) {
                $skippedRows[] = "Row {$rowNumber}: Invalid character encoding.";
                continue;
            }

            $position = 0;

            $price = $formatter->parse(
                $priceText,
                \NumberFormatter::TYPE_DOUBLE,
                $position
            );

            if ($price === false || $position !== strlen($priceText)) {
                $skippedRows[] = "Row {$rowNumber}: Invalid price '{$priceText}'.";
                continue;
            }

            // Create or update the quote.
            $quote = Quote::updateOrCreate(
                [
                    'security_id' => $securityId,
                    'quote_date' => $date,
                ],
                [
                    'price' => $price,
                ]
            );

            $imported[] = $quote;
        }

        $count = count($imported);
        $skipped = count($skippedRows);

        // All rows imported successfully.
        if ($skipped === 0) {
            return back()->with(
                'success',
                "{$count} quotes imported."
            );
        }

        // Some or all rows failed.
        $messages = [
            "{$count} quotes imported. {$skipped} rows failed.",
            ...$skippedRows,
        ];

        return back()
            ->withErrors([
                'raw' => $messages,
            ])
            ->withInput();
    }
    
    public function destroyFiltered(Request $request)
    {
        $validated = $request->validate([
            'security_id' => 'nullable|exists:securities,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        // Prevent accidentally deleting all quotes.
        if (
            empty($validated['security_id']) &&
            empty($validated['from_date']) &&
            empty($validated['to_date'])
        ) {
            return back()->withErrors([
                'filters' => 'Please select at least one filter before deleting quotes.',
            ]);
        }

        $query = Quote::query()
            ->when($validated['security_id'] ?? null, fn($q, $securityId) =>
                $q->where('security_id', $securityId)
            )
            ->when($validated['from_date'] ?? null, fn($q, $fromDate) =>
                $q->whereDate('quote_date', '>=', $fromDate)
            )
            ->when($validated['to_date'] ?? null, fn($q, $toDate) =>
                $q->whereDate('quote_date', '<=', $toDate)
            );

        $count = $query->delete();

        return redirect()
            ->route('quotes.index')
            ->with('success', "{$count} quotes deleted.");
    }    
}