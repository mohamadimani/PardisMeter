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
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the hosting proxy / CDN (e.g. Cloudflare) so the real visitor
        // IP and country reach the app for geo-based language routing.
        $middleware->trustProxies(at: '*');

        // Appended to the web group so it wraps every public page. The actual
        // write happens in its terminate(), after the response has been sent,
        // so it costs the visitor nothing.
        $middleware->appendToGroup('web', \App\Http\Middleware\TrackVisit::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
