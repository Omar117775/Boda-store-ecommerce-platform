<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Links in emails are built from the request's host, so outside local
        // development only APP_URL's host (and its subdomains) is accepted.
        $middleware->trustHosts();

        // Lets a password change sign out the account on every other device.
        $middleware->authenticateSessions();

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Locale must resolve before anything renders or validates.
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'verified.optional' => \App\Http\Middleware\EnsureAccountIsActive::class,
        ]);

        // Every form POST is CSRF-protected by Laravel's default web stack.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
