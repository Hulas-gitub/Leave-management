<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Active le middleware Sanctum pour les applications SPA (authentification par tokens Bearer)
        $middleware->statefulApi();

        // L'API s'authentifie par jeton Bearer (Authorization header) : pas de CSRF sur api/*
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);

        // Enregistre les middlewares de sécurité (compte actif, contrôle des 7 rôles, droits fins)
        $middleware->alias([
            'active'     => \App\Http\Middleware\EnsureAccountIsActive::class,
            'role'       => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
