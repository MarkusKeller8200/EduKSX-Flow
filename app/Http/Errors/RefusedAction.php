<?php

namespace App\Http\Errors;

use App\Engine\EngineError;
use EduKSX\Core\Eloquent\StaleModel;
use EduKSX\Core\Http\Problem;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

/** Abgelehnte Aktionen: als Meldung auf derselben Seite, für die API als Problem (409 bzw. 403). */
final class RefusedAction
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->dontReport([EngineError::class, StaleModel::class]);
        $exceptions->render(function (EngineError $e, Request $request): ?Response {
            return Problem::handles($request) ? Problem::fromThrowable(ProblemException::common(409, 'conflict', $e->getMessage()), $request) : self::back($e, $request);
        });
        $exceptions->render(fn (StaleModel $e, Request $request): ?Response => self::back($e, $request));
        // Laravel wandelt AuthorizationException vor dem Rendern um; der Grund steht in der Meldung
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request): ?Response => $e->getPrevious() instanceof AuthorizationException && ! $request->isMethodSafe() ? self::back($e, $request) : null);
    }

    private static function back(Throwable $e, Request $request): ?Response
    {
        if (Problem::handles($request) || ! $request->hasSession()) {
            return null;
        }

        return $request->expectsJson() && ! $request->hasHeader('X-Inertia')
            ? response()->json(['message' => $e->getMessage()], $e instanceof AccessDeniedHttpException ? 403 : 409)
            : back(303)->withErrors(['action' => $e->getMessage() === 'This action is unauthorized.' ? 'Dafür fehlt Ihnen das Recht.' : $e->getMessage()]);
    }
}
