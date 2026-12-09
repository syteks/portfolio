<?php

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
    ->withMiddleware(function (Middleware $middleware) {
        // Cloud Run's front end reaches us from internal ranges; never trust X-Forwarded-Host.
        $middleware->trustProxies(
            at: ['127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '169.254.0.0/16', '::1', 'fc00::/7', 'fe80::/10'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

// Production .env is a Secret Manager file mounted by Cloud Run.
if (($secretsFile = getenv('APP_SECRETS_FILE')) && ! $app->configurationIsCached()) {
    if (! is_readable($secretsFile)) {
        throw new RuntimeException("APP_SECRETS_FILE is not readable: {$secretsFile}");
    }

    $app->useEnvironmentPath(dirname($secretsFile))->loadEnvironmentFrom(basename($secretsFile));
}

return $app;
