<?php

namespace App\Auth;

use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\Totp;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Zweiter Faktor der lokalen Konten (TOTP-Pflicht) mit den Bausteinen von eduksx/core. */
final class TwoFactor
{
    /** Sitzung: zweiter Faktor in dieser Sitzung bestätigt */
    public const SESSION_CONFIRMED = 'auth.two_factor_confirmed_at';

    /** Sitzung: letzte frische Bestätigung vor heiklen Aktionen der Administration */
    public const SESSION_STEP_UP = 'auth.two_factor_step_up_at';

    /** Sitzung: Passwort richtig, zweiter Schritt offen */
    public const SESSION_PENDING_ID = 'login.id';

    public const SESSION_PENDING_AT = 'login.at';

    public const PENDING_SECONDS = 600;

    public static function isFresh(Request $request, int $minutes): bool
    {
        $at = max((int) $request->session()->get(self::SESSION_CONFIRMED, 0), (int) $request->session()->get(self::SESSION_STEP_UP, 0));

        return $at > 0 && now()->getTimestamp() - $at <= $minutes * 60;
    }

    /** Person anmelden, sobald beide Faktoren geprüft sind (Code oder Passkey). */
    public function signIn(Request $request, User $user): void
    {
        TwoFactorThrottle::clear($user, $request->ip());
        $this->forgetPending($request);
        Auth::login($user);
        $user->forceFill(['last_login_on' => now()->toDateString()])->save();
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_CONFIRMED, now()->getTimestamp());
    }

    /** Neuen, noch unbestätigten Schlüssel erzeugen. */
    public function start(User $user): string
    {
        $secret = Totp::secret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null])->save();

        return $secret;
    }

    /**
     * Ersten Code prüfen und bestätigen.
     *
     * @return list<string>|null Wiederherstellungscodes im Klartext (nur dieses eine Mal); null = Code falsch
     */
    public function confirm(User $user, string $code): ?array
    {
        if ($user->two_factor_secret === null || ! $this->verifyTotp($user, $code)) {
            return null;
        }
        ['plain' => $plain, 'hashes' => $hashes] = RecoveryCodes::generate();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $hashes])->save();
        LocalLogin::log('mfa.enabled', $user->organization_id, new Actor('user', $user->id), ['user_id' => $user->id]);

        return $plain;
    }

    /** Code aus der App oder Wiederherstellungscode prüfen; ein Wiederherstellungscode wird verbraucht. */
    public function check(User $user, string $code): bool
    {
        if (! $user->hasTwoFactor()) {
            return false;
        }
        if ($this->verifyTotp($user, $code)) {
            return true;
        }
        $remaining = RecoveryCodes::use($code, $user->two_factor_recovery_codes ?? []);
        if ($remaining === null) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
        LocalLogin::log('mfa.recovery_used', $user->organization_id, new Actor('user', $user->id), ['user_id' => $user->id, 'remaining' => count($remaining)]);

        return true;
    }

    /** Konto aus dem ersten Schritt der Anmeldung (Passwort richtig), sonst null. */
    public function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_PENDING_ID);
        $at = (int) $request->session()->get(self::SESSION_PENDING_AT, 0);
        $user = is_string($id) && now()->getTimestamp() - $at <= self::PENDING_SECONDS ? User::query()->find($id) : null;
        if ($user === null || ! $user->isActive()) {
            $this->forgetPending($request);

            return null;
        }

        return $user;
    }

    public function forgetPending(Request $request): void
    {
        $request->session()->forget([self::SESSION_PENDING_ID, self::SESSION_PENDING_AT]);
    }

    private function verifyTotp(User $user, string $code): bool
    {
        $step = Totp::verify((string) $user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step === null) {
            return false;
        }
        $user->forceFill(['two_factor_last_step' => $step])->save();

        return true;
    }
}
