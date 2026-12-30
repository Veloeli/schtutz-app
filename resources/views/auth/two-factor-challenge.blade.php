@extends('layouts.app')

@section('content')

<h2 class="mb-4">Two-Factor Authentication</h2>

<div class="card mb-4">
    <div class="card-header">
        Verify Your Identity
    </div>

    <div class="card-body">

        @if (request()->boolean('recovery'))

            {{-- RECOVERY CODE --}}

            <p class="text-muted">
                Enter one of your recovery codes.
            </p>

            <form method="POST"
                  action="{{ route('two-factor.login.store') }}">

                @csrf

                <div class="mb-3">
                    <label for="recovery_code" class="form-label">
                        Recovery Code
                    </label>

                    <input
                        type="text"
                        id="recovery_code"
                        name="recovery_code"
                        class="form-control"
                        autocomplete="off"
                        autofocus
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Verify
                </button>

            </form>

            <div class="mt-3">
                <a href="{{ url()->current() }}">
                    Use authentication code instead
                </a>
            </div>

        @else

            {{-- AUTHENTICATION CODE --}}

            <p class="text-muted">
                Enter the six-digit code from your authenticator app.
            </p>

            <form method="POST"
                  action="{{ route('two-factor.login.store') }}">

                @csrf

                <div class="mb-3">
                    <label for="code" class="form-label">
                        Authentication Code
                    </label>

                    <input
                        type="text"
                        id="code"
                        name="code"
                        class="form-control"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autocomplete="one-time-code"
                        autofocus
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Verify
                </button>

            </form>

            <div class="mt-3 text-muted">
                Lost access to your authenticator app?
                <a href="{{ url()->current() }}?recovery=1">
                    Use a recovery code instead.
                </a>
            </div>

        @endif

    </div>
</div>

@endsection