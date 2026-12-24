<?php

namespace App\Http\Middleware;

use App\Auth\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Frische Bestätigung mit dem zweiten Faktor vor Änderungen an Konten und Einstellungen; die Aktion wird nicht nachgeholt. */
final class EnsureRecentTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (TwoFactor::isFresh($request, max(1, (int) config('flow.step_up_minutes', 10)))) {
            return $next($request);
        }
        if ($request->expectsJson() && ! $request->inertia()) {
            $request->session()->put('url.intended', url()->previous());

            return response()->json(['step_up' => '/bestaetigen'], 403);
        }
        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : url()->previous());

        return redirect()->route('step-up')->with('status', 'Bitte bestätigen Sie diese Aktion mit Passkey oder Code und wiederholen Sie sie danach.');
    }
}
