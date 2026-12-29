@extends('layouts.app')

@section('content')
<div class="container mt-5" style="max-width: 480px;">
    <h2 class="mb-4">Register</h2>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input
                id="name"
                class="form-control"
                type="text"
                name="name"
                autocomplete="name"
                required
                autofocus
            >
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                id="email"
                class="form-control"
                type="email"
                name="email"
                autocomplete="username"
                required
            >
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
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
                Confirm Password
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
            Create Account
        </button>
    </form>
</div>
@endsection