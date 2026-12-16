@extends('layouts.app')

@section('content')
    <div class="p-4">
        <h1 class="text-2xl font-bold mb-4">Welcome to Schtutz</h1>

        @auth
            <p class="text-gray-600 d-none d-md-block">
                You’re logged in and ready to start. Use the sidebar to navigate.
            </p>
            <p class="text-gray-600 d-md-none">
                You’re logged in and ready to start. Use the menu icon to navigate.
            </p>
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
