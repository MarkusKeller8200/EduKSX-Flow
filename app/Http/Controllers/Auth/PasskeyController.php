<?php

namespace App\Http\Controllers\Auth;

use App\Auth\TwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Passkeys (KONZEPT-ANMELDUNG §3a, §3d): Anmeldung ohne Passwort, zweiter Faktor, frische Bestätigung und Verwaltung der
 * eigenen Passkeys. Prüfung, Ablage und Protokoll liegen in eduksx/core; hier stehen nur Wege und Konto.
 */
class PasskeyController extends Controller
{
    public function __construct(private readonly TwoFactor $twoFactor) {}

    public function loginOptions(Request $request): JsonResponse
    {
        return response()->json(Passkeys::loginOptions($request));
    }

    public function login(Request $request): JsonResponse
    {
        $active = fn (string $id): bool => User::query()->find($id)?->isActive() ?? false;
        $id = $this->checked(fn (): string => Passkeys::login($request, $this->credential($request), $active));

        return $this->signedIn($request, User::query()->findOrFail($id));
    }

    public function secondFactorOptions(Request $request): JsonResponse
    {
        return response()->json(Passkeys::secondFactorOptions($request, $this->pending($request)->id));
    }

    public function secondFactor(Request $request): JsonResponse
    {
        $user = $this->pending($request);
        $this->checked(fn () => Passkeys::verifySecondFactor($request, $user->id, $this->credential($request)));

        return $this->signedIn($request, $user);
    }

    public function stepUpOptions(Request $request): JsonResponse
    {
        return response()->json(Passkeys::stepUpOptions($request, $this->user($request)));
    }

    public function stepUp(Request $request): JsonResponse
    {
        $this->checked(fn () => Passkeys::confirmStepUp($request, $this->user($request), $this->credential($request)));
        $request->session()->put(TwoFactor::SESSION_STEP_UP, now()->getTimestamp());
        $request->session()->flash('status', 'Bestätigt. Bitte die Aktion wiederholen.');

        return response()->json(['next' => $request->session()->pull('url.intended', '/admin')]);
    }

    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('account', ['email' => $user->email, 'passkeys' => Passkeys::forOwner($user->id), 'recovery_codes' => count($user->two_factor_recovery_codes ?? [])]);
    }

    public function registrationOptions(Request $request): JsonResponse
    {
        $user = $this->user($request);

        // nur der Anmeldename geht an das Gerät, kein voller Name (Datenminimierung)
        return response()->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function store(Request $request): JsonResponse
    {
        $passkey = $this->checked(fn (): array => Passkeys::register($request, $this->user($request)->id, $this->credential($request), $this->label($request)));
        $request->session()->flash('status', "Der Passkey «{$passkey['label']}» ist eingerichtet.");

        return response()->json(['next' => '/konto'], 201);
    }

    public function update(Request $request, string $passkey): RedirectResponse
    {
        $this->checked(fn () => Passkeys::rename($this->user($request)->id, $passkey, $this->label($request)));

        return back()->with('status', 'Gespeichert.');
    }

    public function destroy(Request $request, string $passkey): RedirectResponse
    {
        $user = $this->user($request);
        $this->checked(fn () => Passkeys::remove($user->id, $passkey, secondFactorRequired: true, otherFactor: $user->hasTwoFactor()));

        return back()->with('status', 'Der Passkey ist entfernt. Bitte auch im Gerät bzw. Passwortmanager löschen.');
    }

    private function signedIn(Request $request, User $user): JsonResponse
    {
        $this->twoFactor->signIn($request, $user);

        return response()->json(['next' => $request->session()->pull('url.intended', '/')]);
    }

    private function pending(Request $request): User
    {
        $user = $this->twoFactor->pendingUser($request);
        abort_if($user === null || ! $user->hasTwoFactor(), 409, 'Die Anmeldung ist abgelaufen. Bitte nochmals beginnen.');

        return $user;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function credential(Request $request): string
    {
        // als Text, damit die Antwort des Browsers unverändert zur Prüfung kommt
        $data = $request->validate(['credential' => ['required', 'string', 'max:20000']]);

        return (string) $data['credential'];
    }

    private function label(Request $request): string
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX]], [], ['label' => 'Bezeichnung']);

        return (string) $data['label'];
    }

    /**
     * Abgewiesen wird mit einer Meldung, die nicht verrät, ob Konto oder Passkey bestehen (PK6).
     *
     * @template T
     *
     * @param  Closure(): T  $step
     * @return T
     */
    private function checked(Closure $step): mixed
    {
        try {
            return $step();
        } catch (PasskeyFailed $e) {
            throw ValidationException::withMessages(['passkey' => match ($e->reason) {
                'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
                'label' => 'Die Bezeichnung hat 1 bis '.Passkeys::LABEL_MAX.' Zeichen.',
                'last_factor' => 'Der letzte Faktor lässt sich nicht entfernen.',
                default => __('eduksx::auth.passkey_failed'),
            }]);
        }
    }
}
