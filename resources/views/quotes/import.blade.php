@extends('layouts.app')

@section('content')

<h2 class="h3 mb-4">Import Quotes</h2>

<form method="POST" action="{{ route('quotes.import.process') }}">
    @csrf

    <div class="row">

        {{-- Preselect Date --}}
        <div class="col-md-4 mb-3">
            <label for="fixed_date" class="form-label">
                Date (optional)
            </label>

            <input
                type="date"
                name="fixed_date"
                id="fixed_date"
                class="form-control @error('fixed_date') is-invalid @enderror"
                value="{{ old('fixed_date', now()->format('Y-m-d')) }}"
            >
        </div>

        {{-- Preselect Security --}}
        <div class="col-md-8 mb-3">
            <label for="security_id" class="form-label">
                Security (optional)
            </label>

            <select
                name="security_id"
                id="security_id"
                class="form-select @error('security_id') is-invalid @enderror"
            >
                <option value="">
                    — Detect from first column —
                </option>

                @foreach($securities as $security)
                    <option
                        value="{{ $security->id }}"
                        @selected(old('security_id') == $security->id)
                    >
                        {{ $security->name }}
                    </option>
                @endforeach
            </select>
        </div>

    </div>

    {{-- Selection Help --}}
    <div class="form-text mb-3">
        Select a security to import dates and prices,
        or select a date to import securities and prices.
    </div>

    {{-- Paste Area --}}
    <div class="mb-3">
        <label for="raw" class="form-label">
            Paste Spreadsheet Data
        </label>

        <textarea
            name="raw"
            id="raw"
            rows="10"
            class="form-control @error('raw') is-invalid @enderror"
            placeholder="Paste rows from Excel or Google Sheets here..."
        >{{ old('raw') }}</textarea>
    </div>

    {{-- Import Locale --}}
    <div class="mb-3">
        <label for="import_locale" class="form-label">
            Import format
        </label>

        <select
            name="import_locale"
            id="import_locale"
            class="form-select @error('import_locale') is-invalid @enderror"
            required
        >
            @foreach([
                'de_CH' => 'Switzerland (German): 1’234.56 / 31.12.2026',
                'fr_CH' => 'Switzerland (French): 1 234,56 / 31.12.2026',
                'it_CH' => 'Switzerland (Italian): 1’234.56 / 31.12.2026',
                'de_DE' => 'Germany: 1.234,56 / 31.12.2026',
                'fr_FR' => 'France: 1 234,56 / 31/12/2026',
                'it_IT' => 'Italy: 1.234,56 / 31/12/2026',
                'en_GB' => 'United Kingdom: 1,234.56 / 31/12/2026',
                'en_US' => 'United States: 1,234.56 / 12/31/2026',
            ] as $locale => $label)
                <option
                    value="{{ $locale }}"
                    @selected(
                        old(
                            'import_locale',
                            auth()->user()->import_locale ?? 'de_CH'
                        ) === $locale
                    )
                >
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- Actions --}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            Analyze and Import
        </button>

        <a href="{{ route('quotes.index') }}" class="btn btn-secondary">
            Back to Quotes
        </a>
    </div>

</form>

@endsection