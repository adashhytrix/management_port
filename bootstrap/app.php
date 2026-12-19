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
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);
        $middleware->alias([
            'area' => \App\Http\Middleware\EnsureAreaAccess::class,
        ]);
        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request) {
            $user = $request->user();

            $area = $user?->dashboardArea();

            return $area ? route($area.'.dashboard') : route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
