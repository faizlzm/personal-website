
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

$app->afterBootstrapping(
    LoadConfiguration::class,
    function (Application $app): void {
        $configuredPath = $app['config']->get('app.public_path');

        if ($configuredPath === null || $configuredPath === '') {
            return;
        }

        if (! is_string($configuredPath)) {
            throw new RuntimeException('Invalid APP_PUBLIC_PATH.');
        }

        $normalizedPath = str_replace('\\', '/', $configuredPath);

        if (
            ! str_starts_with($normalizedPath, '/') &&
            ! preg_match('~^[A-Za-z]:/~', $normalizedPath)
        ) {
            throw new RuntimeException(
                'APP_PUBLIC_PATH must be an absolute path.'
            );
        }

        $publicPath = realpath($configuredPath);
        $basePath = realpath($app->basePath());

        if ($publicPath === false || ! is_dir($publicPath) || $basePath === false) {
            throw new RuntimeException(
                'APP_PUBLIC_PATH must point to an existing directory.'
            );
        }

        $publicRoot = rtrim(str_replace('\\', '/', $publicPath), '/');
        $appRoot = rtrim(str_replace('\\', '/', $basePath), '/');

        if (PHP_OS_FAMILY === 'Windows') {
            $publicRoot = strtolower($publicRoot);
            $appRoot = strtolower($appRoot);
        }

        if (
            $publicRoot === $appRoot ||
            str_starts_with($appRoot.'/', $publicRoot.'/') ||
            str_starts_with($publicRoot.'/', $appRoot.'/')
        ) {
            throw new RuntimeException(
                'Custom public path must be separate from the application root.'
            );
        }

        $app->usePublicPath($publicPath);
    }
);

return $app;
