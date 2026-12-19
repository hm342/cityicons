<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES');
        $proxyList = is_string($trustedProxies) && trim($trustedProxies) !== ''
            ? ($trustedProxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))))
            : ['127.0.0.1', '::1'];
        $middleware->trustProxies(at: $proxyList);
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Support flat shared-hosting layouts (e.g. Hostinger public_html) where build/ lives directly in basePath
if (!file_exists(dirname(__DIR__) . '/public/build/manifest.json') && file_exists(dirname(__DIR__) . '/build/manifest.json')) {
    $app->usePublicPath(dirname(__DIR__));
}

return $app;
