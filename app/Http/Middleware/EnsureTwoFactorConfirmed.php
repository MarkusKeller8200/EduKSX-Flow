<?php

namespace App\Http\Middleware;

use App\Auth\TwoFactor;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Zugang nur mit aktivem Konto und in dieser Sitzung bestätigtem zweitem Faktor; sonst endet die Sitzung. */
final class EnsureTwoFactorConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $user->isActive() && $user->hasTwoFactor() && $request->session()->has(TwoFactor::SESSION_CONFIRMED)) {
            return $next($request);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->json(['message' => 'Anmeldung mit zweitem Faktor nötig.'], 401) : redirect('/anmelden');
    }
}
