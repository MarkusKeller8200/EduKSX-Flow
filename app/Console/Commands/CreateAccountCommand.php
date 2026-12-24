<?php

namespace App\Console\Commands;

use App\Access\Accounts;
use App\Models\CatalogEntry;
use App\Models\FlowFunction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAccountCommand extends Command
{
    protected $signature = 'flow:konto-anlegen
        {email : Dienstliche E-Mail-Adresse}
        {--name= : Anzeigename (Vorgabe: Teil vor dem @)}
        {--rolle=reader : reader, editor oder admin}
        {--funktionen= : Kürzel der Funktionen, mit Komma getrennt, z. B. SV,SL}
        {--schulhaeuser= : Kürzel der Schulhäuser, mit Komma getrennt; ohne Angabe alle}
        {--zuruecksetzen : Bestehendes Konto: neues Passwort, zweiten Faktor neu einrichten}';

    protected $description = 'Lokales Konto anlegen oder zurücksetzen (einmaliges Passwort, zweiter Faktor beim ersten Anmelden)';

    public function handle(Accounts $accounts): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $functions = self::codes((string) $this->option('funktionen'));
        $sites = self::codes((string) $this->option('schulhaeuser'));
        $user = User::query()->where('email', $email)->first();
        if ($this->option('zuruecksetzen')) {
            if ($user === null) {
                $this->error('Dieses Konto gibt es nicht.');

                return self::FAILURE;
            }
            $this->showPassword($email, $accounts->reset($user));

            return self::SUCCESS;
        }
        $validator = Validator::make(['email' => $email, 'role' => $this->option('rolle'), 'functions' => $functions, 'sites' => $sites], [
            'email' => ['required', 'email', 'max:254'],
            'role' => ['required', 'in:'.implode(',', array_keys(User::ROLES))],
            'functions.*' => ['in:'.implode(',', FlowFunction::query()->where('is_active', true)->pluck('code')->all())],
            'sites.*' => ['in:'.implode(',', CatalogEntry::query()->where('catalog', 'site')->pluck('code')->all())],
        ], ['sites.*.in' => '--schulhaeuser: «:input» gibt es nicht.', 'role.in' => '--rolle: reader, editor oder admin.', 'functions.*.in' => '--funktionen: «:input» gibt es nicht. Zuerst flow:grundbestand ausführen.']);
        if ($validator->fails() || $user !== null) {
            $this->error($user !== null ? 'Das Konto besteht schon. Mit --zuruecksetzen ein neues Passwort setzen.' : implode("\n", $validator->errors()->all()));

            return self::FAILURE;
        }
        $created = $accounts->create((string) ($this->option('name') ?: Str::before($email, '@')), $email, (string) $this->option('rolle'), $functions, $sites);
        $this->showPassword($email, $created['password']);

        return self::SUCCESS;
    }

    /** @return list<string> */
    private static function codes(string $list): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $list))));
    }

    private function showPassword(string $email, string $password): void
    {
        $this->info("Konto: {$email}");
        $this->line("Einmal-Passwort: {$password}");
        $this->line('Es erscheint nur jetzt. Den zweiten Faktor richten Sie beim ersten Anmelden ein.');
    }
}
