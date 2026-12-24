<?php

namespace App\Access;

use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Lokale Konten verwalten, für Administration und Befehlszeile. Passwörter entstehen zufällig und erscheinen nur einmal. */
final class Accounts
{
    /**
     * @param  list<string>  $functions
     * @return array{user: User, password: string}
     */
    public function create(string $name, string $email, string $role, array $functions): array
    {
        $password = $this->password();
        $user = User::query()->create(['organization_id' => Organization::id(), 'name' => $name, 'email' => Str::lower(trim($email)), 'password' => $password, 'role' => $role, 'functions' => $functions]);
        $this->log('account.created', $user, ['role' => $role]);

        return ['user' => $user, 'password' => $password];
    }

    /** @param  list<string>  $functions */
    public function update(User $user, string $name, string $role, array $functions): void
    {
        if ($user->role === 'admin' && $role !== 'admin') {
            $this->keepAdministrator($user);
        }
        $previous = $user->role;
        $user->fill(['name' => $name, 'role' => $role, 'functions' => $functions])->save();
        $this->log('roles.changed', $user, ['from' => $previous, 'to' => $role]);
    }

    /** Neues Passwort; der zweite Faktor wird beim nächsten Anmelden neu eingerichtet und alle Sitzungen enden. */
    public function reset(User $user): string
    {
        $password = $this->password();
        $user->forceFill(['password' => $password, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null, 'disabled_at' => null])->save();
        $this->endSessions($user);
        $this->log('password.reset', $user);
        $this->log('mfa.reset', $user);

        return $password;
    }

    public function lock(User $user): void
    {
        if ((string) Auth::id() === $user->id) {
            throw ValidationException::withMessages(['action' => 'Das eigene Konto lässt sich nicht sperren.']);
        }
        $this->keepAdministrator($user);
        $user->forceFill(['disabled_at' => now()])->save();
        $this->endSessions($user);
        $this->log('account.locked', $user);
    }

    public function unlock(User $user): void
    {
        $user->forceFill(['disabled_at' => null])->save();
        $this->log('account.unlocked', $user);
    }

    private function keepAdministrator(User $user): void
    {
        if ($user->role === 'admin' && ! User::query()->where('organization_id', $user->organization_id)->where('role', 'admin')->whereNull('disabled_at')->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['action' => 'Mindestens ein aktives Konto braucht die Rolle Administration.']);
        }
    }

    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->where('user_id', $user->id)->delete();
        }
    }

    /** @param  array<string, mixed>  $details */
    private function log(string $action, User $user, array $details = []): void
    {
        SecurityLog::step($action, ['type' => 'account', 'id' => $user->id], 'ok', $user->organization_id, $details, null, Auth::id() === null ? null : new Actor('user', (string) Auth::id()));
    }

    private function password(): string
    {
        do {
            $password = Str::password(20, true, true, false);
        } while (PasswordRules::isBlocked($password));

        return $password;
    }
}
