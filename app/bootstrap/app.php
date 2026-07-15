<?php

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
        $middleware->validateCsrfTokens(except: [
            'webhooks/evolution/whatsapp',
            'webhook/mercadopago/*',
            // API do PDV usa Bearer token próprio (waiter_sessions), sem cookie de sessão
            'pdv/*/api/*',
        ]);

        $middleware->alias([
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'impersonation' => \App\Http\Middleware\InjectImpersonationBanner::class,
            'subscription' => \App\Http\Middleware\EnsureSubscriptionActive::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\InjectImpersonationBanner::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Renderiza JSON tanto para rotas api/* quanto para qualquer requisição
        // que declare explicitamente esperar JSON (Accept: application/json ou XHR).
        // Isso evita que os endpoints AJAX do storefront (/loja/*) retornem HTML
        // de redirect em caso de erro (CSRF, validação, exception), permitindo
        // que o front exiba mensagens de erro claras.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson() || $request->ajax(),
        );
    })->create();
