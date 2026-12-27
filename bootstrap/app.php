<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        then: function ($app): void {
            // Admin & customer dilindungi sebelum catch-all undangan terdaftar.
            Illuminate\Support\Facades\Route::middleware('web')->group(__DIR__.'/../routes/customer.php');
            Illuminate\Support\Facades\Route::middleware('web')->group(__DIR__.'/../routes/admin.php');
            Illuminate\Support\Facades\Route::middleware('web')->group(__DIR__.'/../routes/invitation-catchall.php');
        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
