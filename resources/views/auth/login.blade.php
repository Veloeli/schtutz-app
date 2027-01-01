@extends('layouts.app')

@section('content')
<div class="container mt-5" style="max-width: 440px;">

    <div class="card shadow-sm">

        <div class="card-body p-4">

            <h3 class="text-center mb-4">Sign in to Schtutz</h3>

            @if (session('status'))
                <div class="alert alert-info">
                    {{ session('status') }}
                </div>
            @endif

            {{-- PASSKEY LOGIN --}}
            <button
                type="button"
                id="passkeyLoginButton"
                class="btn btn-primary w-100 py-2"
            >
                <i class="bi bi-key me-2"></i>
                Sign in with passkey
            </button>

            <div
                id="passkeyLoginError"
                class="alert alert-danger mt-3 d-none"
                role="alert"
            ></div>

            {{-- DIVIDER --}}
            <div class="d-flex align-items-center my-4">
                <hr class="flex-grow-1">
                <span class="px-3 text-muted small">or use your password</span>
                <hr class="flex-grow-1">
            </div>

            {{-- PASSWORD LOGIN --}}
            <form method="POST" action="{{ route('login.store') }}">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        class="form-control"
                        type="email"
                        name="email"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input
                        id="password"
                        class="form-control"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="mb-3 form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="remember"
                    >
                    <label class="form-check-label" for="remember">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-secondary w-100">
                    Sign in with password
                </button>
            </form>

            {{-- FOOTER --}}
            <div class="text-center mt-4 small">
                <a href="{{ route('password.request') }}">
                    Forgot your password?
                </a>

                <span class="mx-2 text-muted">·</span>

                <a href="{{ route('register') }}">
                    Create an account
                </a>
            </div>

        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('passkeyLoginButton');
    const error = document.getElementById('passkeyLoginError');

    if (!button) return;

    button.addEventListener('click', async () => {
        error.classList.add('d-none');
        button.disabled = true;

        try {
            const remember = document.getElementById('remember')?.checked ?? false;

            const response = await window.Passkeys.verify({
                remember: remember,
            });

            if (response?.redirect) {
                window.location.href = response.redirect;
            } else {
                window.location.href = '/';
            }

        } catch (err) {
            console.error('Passkey login failed:', err);

            error.textContent = 'Passkey authentication failed. Please try again.';
            error.classList.remove('d-none');

        } finally {
            button.disabled = false;
        }
    });
});
</script>
@endsection