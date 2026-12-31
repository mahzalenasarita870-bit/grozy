<?php

use App\Http\Middleware\EnsureAdminOrSeller;
use App\Http\Middleware\EnsureSellerOnly;
use App\Http\Middleware\EnsureSuperAdmin;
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
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'api/*',
            'payment-simulator/*',
            'payout-simulator/*',
        ]);

        $middleware->alias([
            'admin_or_seller' => EnsureAdminOrSeller::class,
            'seller_only' => EnsureSellerOnly::class,
            'super_admin' => EnsureSuperAdmin::class,
        ]);

        $middleware->redirectGuestsTo(fn ($request) => $request->is('api/*') ? null : route('web.login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
