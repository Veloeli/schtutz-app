<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->render(function (
            InvalidSignatureException $e,
            Request $request
        ) {
            if ($request->routeIs('verification.verify')) {
                return redirect('/')
                    ->with('error', 'This confirmation link is no longer valid. Please request a new one.');
            }

            if ($request->routeIs('profile.email.verify')) {
                return redirect()->route('profile.edit')
                    ->with('error', 'This confirmation link is no longer valid. Please request a new one.');
            }

            return null;
        });

    })
    ->create();