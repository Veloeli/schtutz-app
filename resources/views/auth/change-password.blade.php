@extends('layouts.app')

@section('content')
<div class="container mt-5" style="max-width: 480px;">
    <h2 class="mb-4">Change Password</h2>

    @if (session('status') === 'password-updated')
        
        <div class="alert alert-success" role="alert">
            Your password has been updated successfully.
        </div>
        
    @else

        <form method="POST" action="{{ route('user-password.update') }}">
            @csrf
            @method('PUT')

            <input
                type="text"
                name="username"
                value="{{ auth()->user()->email }}"
                autocomplete="username"
                hidden
            >

            <div class="mb-3">
                <label for="current_password" class="form-label">
                    Current Password
                </label>

                <input
                    id="current_password"
                    class="form-control"
                    type="password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">
                    New Password
                </label>

                <input
                    id="password"
                    class="form-control"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="password_confirmation" class="form-label">
                    Confirm New Password
                </label>

                <input
                    id="password_confirmation"
                    class="form-control"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Update
            </button>
        </form>
    @endif

</div>
@endsection