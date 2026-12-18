@extends('layouts.app')

@section('content')
    <div class="p-4">
        <h1 class="text-2xl font-bold mb-4">Welcome to Schtutz</h1>

        @auth
            @if (auth()->user()->hasVerifiedEmail())

                {{-- VERIFIED USER --}}
                <p class="text-gray-600 d-none d-md-block">
                    You’re logged in and ready to start. Use the sidebar to navigate.
                </p>

                <p class="text-gray-600 d-md-none">
                    You’re logged in and ready to start. Use the menu icon to navigate.
                </p>

            @else

                {{-- UNVERIFIED USER --}}
                <p>
                    We've sent a verification link to
                    <strong>{{ auth()->user()->email }}</strong>.
                </p>

                <p>
                    Please check your inbox and confirm your email address
                    before using Schtutz.
                </p>

                @if (session('status') === 'verification-link-sent')
                    <div class="alert alert-success" role="alert">
                        A new verification link has been sent.
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf

                    <button type="submit" class="btn btn-primary">
                        Resend Confirmation Email
                    </button>
                </form>

                {{-- REFRESH WHEN RETURNING FROM EMAIL CONFIRMATION --}}
                <script>
                    document.addEventListener('visibilitychange', function () {
                        if (!document.hidden) {
                            window.location.reload();
                        }
                    });
                </script>

            @endif
        @endauth

        @guest
            <p class="text-gray-600 mb-3">
                I have no idea who you are.
            </p>

            <a href="{{ route('login') }}" class="btn btn-primary">
                Login
            </a>
        @endguest
    </div>
@endsection