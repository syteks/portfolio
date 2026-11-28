<?php

use App\Http\Middleware\TrustProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: TrustProxies::class);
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
