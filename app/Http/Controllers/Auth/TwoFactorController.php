<?php

namespace App\Http\Controllers\Auth;

use App\Auth\TwoFactor;
use App\Auth\TwoFactorThrottle;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Totp;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Zweiter Schritt der Anmeldung und frische Bestätigung vor heiklen Aktionen. Angemeldet wird erst nach dem richtigen Code. */
class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactor $twoFactor) {}

    public function challenge(Request $request): Response|RedirectResponse
    {
        $user = $this->twoFactor->pendingUser($request);

        return $user === null || ! $user->hasTwoFactor() ? redirect()->route('login') : Inertia::render('auth/two-factor-challenge', ['account' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $code = $this->code($request);
        $user = $this->twoFactor->pendingUser($request);
        if ($user === null || ! $user->hasTwoFactor()) {
            return redirect()->route('login');
        }
        $this->throttle($request, $user);
        if (! $this->twoFactor->check($user, $code)) {
            $this->failed($request, $user);
        }

        return $this->signIn($request, $user);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->twoFactor->forgetPending($request);

        return redirect()->route('login');
    }

    public function setup(Request $request): Response|RedirectResponse
    {
        $user = $this->twoFactor->pendingUser($request);
        if ($user === null) {
            return redirect()->route('login');
        }
        if ($user->hasTwoFactor()) {
            return redirect()->route('login.code');
        }
        $secret = $user->two_factor_secret ?? $this->twoFactor->start($user);

        return Inertia::render('auth/two-factor-setup', ['account' => $user->email, 'secret' => trim(chunk_split($secret, 4, ' ')), 'uri' => Totp::uri($secret, $user->email)]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $code = $this->code($request);
        $user = $this->twoFactor->pendingUser($request);
        if ($user === null || $user->hasTwoFactor()) {
            return redirect()->route('login');
        }
        $this->throttle($request, $user);
        $codes = $this->twoFactor->confirm($user, $code);
        if ($codes === null) {
            $this->failed($request, $user, 'Der Code stimmt nicht. Uhrzeit des Handys prüfen und den aktuellen Code eingeben.');
        }
        $this->signIn($request, $user);

        return redirect()->route('two-factor.codes')->with('recovery_codes', $codes);
    }

    /** Wiederherstellungscodes einmal anzeigen, direkt nach der Einrichtung. */
    public function codes(Request $request): Response|RedirectResponse
    {
        $codes = $request->session()->get('recovery_codes');

        return is_array($codes) && $codes !== [] ? Inertia::render('auth/recovery-codes', ['codes' => array_values(array_filter($codes, is_string(...))), 'next' => '/']) : redirect('/');
    }

    public function stepUp(): Response
    {
        return Inertia::render('auth/step-up');
    }

    public function confirmStepUp(Request $request): RedirectResponse
    {
        $code = $this->code($request);
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }
        $this->throttle($request, $user);
        if (! $this->twoFactor->check($user, $code)) {
            $this->failed($request, $user);
        }
        TwoFactorThrottle::clear($user, $request->ip());
        $request->session()->put(TwoFactor::SESSION_STEP_UP, now()->getTimestamp());

        return redirect()->intended('/admin')->with('status', 'Bestätigt. Bitte die Aktion wiederholen.');
    }

    private function code(Request $request): string
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);

        return (string) $data['code'];
    }

    private function throttle(Request $request, User $user): void
    {
        $wait = TwoFactorThrottle::blockedFor($user, $request->ip());
        if ($wait > 0) {
            LocalLogin::log('login.locked', $user->organization_id, new Actor('user', $user->id), ['step' => 'totp']);
            throw ValidationException::withMessages(['code' => "Zu viele Versuche. Bitte in {$wait} Sekunden nochmals."]);
        }
    }

    private function failed(Request $request, User $user, string $message = 'Der Code stimmt nicht.'): never
    {
        TwoFactorThrottle::hit($user, $request->ip());
        LocalLogin::log('login.failed', $user->organization_id, new Actor('user', $user->id), ['step' => 'totp']);
        throw ValidationException::withMessages(['code' => $message]);
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        TwoFactorThrottle::clear($user, $request->ip());
        $this->twoFactor->forgetPending($request);
        Auth::login($user);
        $user->forceFill(['last_login_on' => now()->toDateString()])->save();
        $request->session()->regenerate();
        $request->session()->put(TwoFactor::SESSION_CONFIRMED, now()->getTimestamp());
        LocalLogin::log('login.succeeded', $user->organization_id, new Actor('user', $user->id));

        return redirect()->intended('/');
    }
}
