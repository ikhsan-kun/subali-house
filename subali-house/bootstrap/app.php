<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Daftarkan alias middleware
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'tenant' => \App\Http\Middleware\TenantMiddleware::class,
        ]);

        // Kecualikan route yang tidak membutuhkan CSRF (Midtrans webhook & IoT devices)
        $middleware->validateCsrfTokens(except: [
            'payment/notification',
            'face/test-iot/verify',
            'api/iot/*',
            'api/v1/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
