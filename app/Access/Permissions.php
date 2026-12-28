<?php

namespace App\Access;

use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\Expression;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Was die Person in ihrer aktiven Funktion darf (KONZEPT-FLOW 2). Immer beides: das Recht der Rolle (reader, editor, admin)
 * und die zuständige Funktion. Die Oberfläche blendet danach aus, geprüft wird hier.
 */
final class Permissions
{
    /** Recht → [Recht der Rolle, zuständige Funktionen] */
    public const RULES = [
        'runs.start' => ['runs.write', null],
        'templates.edit' => ['templates.write', ['SV']],
        'templates.release' => ['templates.write', ['SV', 'RV']],
        'steering' => ['templates.write', ['SV', 'RV']],
        'responsibilities.edit' => ['catalogs.write', ['SV', 'RV']],
        'catalogs.edit' => ['catalogs.write', ['SV', 'RV']],
        'substitutions.edit' => ['catalogs.write', ['SV', 'SL', 'SPr']],
        'calls.confirm' => ['runs.write', null],
        'triggers.fire' => ['runs.write', ['SV', 'ICT']],
    ];

    /** Funktionen, die alle Abläufe sehen: sie koordinieren, führen oder prüfen. */
    public const SEE_ALL_RUNS = ['SV', 'SL', 'SPr', 'RV'];

    public function __construct(private readonly Request $request, private readonly ActiveFunction $function, private readonly Directory $directory, private readonly Engine $engine, private readonly Sites $sites) {}

    public function allows(string $rule): bool
    {
        [$ability, $functions] = self::RULES[$rule];

        return Gate::allows($ability) && ($functions === null ? $this->function->code() !== null : in_array($this->function->code(), $functions, true));
    }

    public function authorize(string $rule): void
    {
        if (! $this->allows($rule)) {
            $names = self::RULES[$rule][1] === null ? 'eine Funktion' : $this->directory->names(self::RULES[$rule][1]);
            throw new AuthorizationException("Dafür ist {$names} zuständig.");
        }
    }

    /** @return array<string, bool> */
    public function map(): array
    {
        $map = [];
        foreach (array_keys(self::RULES) as $rule) {
            $map[$rule] = $this->allows($rule);
        }
        $user = $this->request->user();
        foreach (['logs.read', 'administration.access', 'users.manage', 'settings.write', 'persons.read_sensitive'] as $ability) {
            $map[$ability] = $user instanceof User && Gate::forUser($user)->allows($ability);
        }

        return $map;
    }

    /** Kennzahlen gelten für die ganze Schule; wer einem Schulhaus zugeteilt ist, sieht sie darum nicht (KONZEPT-FLOW 3.9). */
    public function seesStatistics(): bool
    {
        return $this->allows('templates.edit') && $this->sites->own() === null;
    }

    /** Alle Abläufe der eigenen Schulhäuser */
    public function seesAllRuns(): bool
    {
        return in_array($this->function->code(), self::SEE_ALL_RUNS, true);
    }

    /**
     * Sieht die aktive Funktion diesen Ablauf? Wer nicht koordiniert, sieht nur Abläufe, an denen die Funktion beteiligt ist
     * (Zuständigkeit, Information, Vertretung, Prozessverantwortung), denn Abläufe nennen Personen (Datenminimierung).
     *
     * @param  iterable<RunStep>  $steps
     */
    public function seesRun(Run $run, iterable $steps): bool
    {
        if (! $this->sites->sees($run->site_code)) {
            return false;
        }
        if ($this->seesAllRuns()) {
            return true;
        }
        $code = $this->function->code();
        if ($code === null) {
            return false;
        }
        $mine = fn (mixed $function): bool => is_string($function) && ($function === $code || $this->directory->substitutes($code, $function));
        if (array_any($run->process_owners, $mine)) {
            return true;
        }
        foreach ($steps as $step) {
            if (array_any([$step->role_code, $step->delegated_to, ...$step->informed, ...$step->approval_roles, $step->four_eyes['first']['function'] ?? null], $mine)) {
                return true;
            }
        }

        return false;
    }

    /** Eingreifen (anhalten, abbrechen, Schritte ändern): Prozessverantwortliche des Ablaufs oder ihre Stellvertretung. */
    public function mayIntervene(Run $run): bool
    {
        $code = $this->function->code();
        if ($code === null || ! Gate::allows('runs.write') || ! $this->sites->sees($run->site_code)) {
            return false;
        }
        $owners = $run->process_owners === [] ? Directory::DEFAULT_OWNERS : array_map(Expression::text(...), $run->process_owners);

        return array_any($owners, fn (string $owner): bool => $owner === $code || $this->directory->substitutes($code, $owner));
    }

    /** Funktion, für die die Person bei diesem Schritt handelt; null = nicht zuständig. */
    public function actsFor(RunStep $step): ?string
    {
        $code = $this->function->code();

        return $code !== null && Gate::allows('runs.write') ? $this->engine->actsFor($step, $code) : null;
    }
}
