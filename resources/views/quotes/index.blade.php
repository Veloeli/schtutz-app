@extends('layouts.app')

@section('content')
<div class="container">

<!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-4">Stock Quotes</h2>

        <a href="{{ route('quotes.import') }}" class="btn btn-primary">
            Import Quotes
        </a>
    </div>

    @php
        $hasFilters = request()->filled('security_id')
            || request()->filled('from_date')
            || request()->filled('to_date');

        $canDelete = $hasFilters && $quotes->total() > 0;
    @endphp

    {{-- Filters --}}
    <form method="GET" action="{{ route('quotes.index') }}" class="card mb-4">
        <div class="card-body">
            <div class="row g-3">

                {{-- Security Filter --}}
                <div class="col-12 col-md-4">
                    <label class="form-label">Security</label>
                    <select name="security_id" class="form-select">
                        <option value="">All</option>
                        @foreach($securities as $security)
                            <option value="{{ $security->id }}"
                                @selected(request('security_id') == $security->id)>
                                {{ $security->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- From Date --}}
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date"
                           value="{{ request('from_date') }}"
                           class="form-control">
                </div>

                {{-- To Date --}}
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date"
                           value="{{ request('to_date') }}"
                           class="form-control">
                </div>

                {{-- Filter and Actions --}}
                <div class="col-12 col-md-2">
                    <label class="form-label d-none d-md-block">&nbsp;</label>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            Filter
                        </button>

                        <div class="dropdown">
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-label="Filter actions"
                                title="Filter actions"
                            >
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <button
                                        type="button"
                                        class="dropdown-item text-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteFilteredQuotesModal"
                                        @disabled(!$canDelete)
                                    >
                                        @if($hasFilters)
                                            Delete {{ $quotes->total() }} filtered quotes...
                                        @else
                                            Delete filtered quotes... (disabled)
                                        @endif
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Quotes Table --}}
    @if($quotes->isEmpty())
        <p class="text-muted">
            No quotes yet.
        </p>
    @else
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Security</th>
                        <th class="text-end">Price</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($quotes as $quote)
                        <tr>
                            <td class="text-wrap" style="white-space: normal;">
                                {{ $quote->security?->name }}
                                <div class="text-muted small">
                                    {{ $quote->quote_date->format('d-m-Y') }}
                                </div>
                            </td>

                            <td class="text-end" style="width: 1%; white-space: nowrap;">
                                {{ number_format($quote->price, 4) }}
                                <div class="text-muted small">
                                    {{ $quote->security?->currency?->name ?? '' }}
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination-sm">
            {{ $quotes->appends(request()->query())->onEachSide(0)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

{{-- DELETE FILTERED QUOTES MODAL --}}
<div class="modal fade"
     id="deleteFilteredQuotesModal"
     tabindex="-1"
     aria-labelledby="deleteFilteredQuotesModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white">

            <div class="modal-header">
                <h5 class="modal-title"
                    id="deleteFilteredQuotesModalLabel">
                    Delete Filtered Quotes
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <div class="modal-body">

                <p>
                    Are you sure you want to delete
                    <strong>{{ $quotes->total() }}</strong>
                    filtered quotes?
                </p>

                <p class="text-warning mb-0">
                    This will delete all quotes matching
                    the current filters, including quotes
                    on other pages.
                    This action cannot be undone.
                </p>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <form method="POST"
                      action="{{ route('quotes.destroy-filtered') }}">
                    @csrf
                    @method('DELETE')

                    <input type="hidden"
                           name="security_id"
                           value="{{ request('security_id') }}">

                    <input type="hidden"
                           name="from_date"
                           value="{{ request('from_date') }}">

                    <input type="hidden"
                           name="to_date"
                           value="{{ request('to_date') }}">

                    <button type="submit"
                            class="btn btn-danger">
                        Delete {{ $quotes->total() }} Quotes
                    </button>
                </form>

            </div>

        </div>
    </div>
</div>
@endsection
