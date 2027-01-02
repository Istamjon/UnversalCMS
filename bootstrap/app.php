<?php

use App\Cms\Install\EnvFile;
use App\Http\Middleware\AddSiteCode;
use App\Http\Middleware\ApiKeyAuth;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\PageCacheMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

EnvFile::ensure(dirname(__DIR__));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        using: function () {
            require __DIR__.'/../routes/web.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([SecurityHeaders::class, EnsureInstalled::class]);
        $middleware->alias(['cms.code' => AddSiteCode::class, 'cms.cache' => PageCacheMiddleware::class, 'cms.key' => ApiKeyAuth::class]);
        $middleware->redirectGuestsTo('/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
