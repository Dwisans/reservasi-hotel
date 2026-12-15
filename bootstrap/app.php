<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percayai proxy (ngrok/Cloudflare) agar skema HTTPS & host asli
        // terbaca benar; tanpa ini asset() menghasilkan URL http:// dan
        // browser memblokir CSS/JS (mixed content) saat diakses via ngrok.
        $middleware->trustProxies(at: '*');

        // Alias `role` dipakai seluruh route panel staf (KONTRAK-ROUTING §1).
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Satu-satunya pengecualian CSRF: webhook payment gateway (PRD-Backend §6.1).
        // Route ini diautentikasi lewat signature key, bukan token sesi.
        $middleware->validateCsrfTokens(except: [
            'api/payments/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
