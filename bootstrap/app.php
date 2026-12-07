<?php
/**
 * Laravel 12 Application Configuration & Middleware Registration
 *
 * @author Ko Soon Lee (25WMR12907)
 */

use App\Http\Middleware\ApiAuth;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // @author Edison Wong Ka Wang (25WMR09826) - Session access protection
        $middleware->web(append: [\App\Http\Middleware\EnsureActiveAccount::class, \Illuminate\Session\Middleware\AuthenticateSession::class]);
        $middleware->alias([
            'api.auth' => ApiAuth::class,
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
