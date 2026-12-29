@extends('layouts.app')

@section('content')

{{-- PAGE HEADER --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Profile</h2>

    @if ($user->pending_email)
        <div class="d-flex flex-wrap gap-2">

            {{-- RESEND CONFIRMATION --}}
            <form method="POST" action="{{ route('profile.email.resend') }}">
                @csrf

                <button type="submit" class="btn btn-primary">
                    Resend Confirmation Email
                </button>
            </form>

            {{-- CANCEL EMAIL CHANGE --}}
            <form method="POST" action="{{ route('profile.email.cancel') }}">
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-danger">
                    Cancel Pending Email Change
                </button>
            </form>

        </div>

    @elseif (!$errors->has('current_password'))
        <a href="{{ route('password.change') }}" class="btn btn-primary">
            Change Password
        </a>
    @endif
</div>

{{-- SUCCESS MESSAGES --}}
@if (session('status') === 'profile-updated')
    <div class="alert alert-success" role="alert">
        Your profile has been updated successfully.
    </div>
@endif

@if (session('status') === 'email-changed')
    <div class="alert alert-success" role="alert">
        Your email address has been successfully updated.
    </div>
@endif

@if (session('status') === 'email-change-cancelled')
    <div class="alert alert-success" role="alert">
        Your pending email change has been cancelled.
    </div>
@endif

@if (session('status') === 'email-change-resent')
    <div class="alert alert-success" role="alert">
        A new confirmation email has been sent to
        <strong>{{ $user->pending_email }}</strong>.
    </div>
@endif

{{-- PENDING EMAIL CHANGE --}}
@if ($user->pending_email)
    <div class="alert alert-info" role="alert">
        <strong>Email Change Pending</strong>

        <div class="mt-2">
            A confirmation link has been sent to
            <strong>{{ $user->pending_email }}</strong>.
        </div>

        <div class="mt-2">
            Your current email address
            <strong>{{ $user->email }}</strong>
            remains active until you confirm the new address.
        </div>
    </div>
@endif

{{-- PERSONAL INFORMATION --}}
<form method="POST" action="{{ route('profile.update') }}">
    @csrf
    @method('PATCH')

    <div class="card mb-4">
        <div class="card-header">
            Personal Information
        </div>

        <div class="card-body">

            {{-- NAME --}}
            <div class="mb-3">
                <label for="name" class="form-label">
                    Name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control"
                    value="{{ old('name', $user->name) }}"
                    required
                >
            </div>

            {{-- EMAIL --}}
            <div class="mb-3">
                <label for="email" class="form-label">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="{{ old('email', $user->email) }}"
                    autocomplete="off"
                    required
                >
            </div>

            {{-- CURRENT PASSWORD --}}
            @if ($errors->has('current_password'))
                <div class="mb-3">
                    <label for="current_password" class="form-label">
                        Current Password
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        class="form-control"
                        autocomplete="current-password"
                        required
                        autofocus
                    >
                </div>
            @endif

        </div>
    </div>

    {{-- PREFERENCES --}}
    <div class="card mb-4">
        <div class="card-header">
            Preferences
        </div>

        <div class="card-body">

            {{-- PREFERRED ROOT --}}
            <div class="mb-3">
                <label for="preferred_root_id" class="form-label">
                    Preferred Rollup Hierarchy
                </label>

                <select
                    id="preferred_root_id"
                    name="preferred_root_id"
                    class="form-select"
                >
                    <option value="">— None —</option>

                    @foreach ($rootRollups as $root)
                        <option
                            value="{{ $root->id }}"
                            @selected(old('preferred_root_id', $user->preferred_root_id) == $root->id)
                        >
                            {{ $root->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- FREEZE AFTER --}}
            <div class="mb-3">
                <label for="freeze_after" class="form-label">
                    Freeze Documents after (months)
                </label>

                <input
                    type="number"
                    id="freeze_after"
                    name="freeze_after"
                    class="form-control"
                    min="1"
                    max="120"
                    step="1"
                    value="{{ old('freeze_after', $user->freeze_after) }}"
                    required
                >
            </div>

        </div>
    </div>

    {{-- SAVE --}}
    <div class="d-flex justify-content-between mt-4">
        <button type="submit" class="btn btn-primary">
            Update
        </button>
    </div>

</form>

@endsection