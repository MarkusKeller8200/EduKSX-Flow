<?php

use App\Http\Errors\ErrorPage;
use App\Http\Errors\RefusedAction;
use App\Http\Middleware\EnsureRecentTwoFactor;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\DatabaseErrors;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use EduKSX\Core\Http\Problem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hinter einem Reverse Proxy (Traefik, Caddy): HTTPS und Client-IP aus den Kopfzeilen des Proxys übernehmen
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SessionTimeout::class, HandleInertiaRequests::class, AddLinkHeadersForPreloadedAssets::class]);
        $middleware->alias(['two-factor' => EnsureTwoFactorConfirmed::class, 'two-factor.fresh' => EnsureRecentTwoFactor::class]);
        $middleware->redirectGuestsTo('/anmelden');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'password', 'context', 'reason', 'remark']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
        RefusedAction::register($exceptions);
        Problem::register($exceptions);
        $exceptions->report(DatabaseErrors::report(...));
        $exceptions->respond(ErrorPage::respond(...));
    })->create();
