<?php

namespace App\Templates;

use App\Engine\Directory;
use App\Engine\Expression;
use App\Engine\StepType;
use App\Models\ModuleEvent;
use App\Models\Template;
use App\Support\Dates;

/** Prüfung einer Vorlage vor der Freigabe (FLW-F-06, 25, 26). */
final class TemplateChecker
{
    public const TO_VERIFY = 'ZU PRÜFEN';

    /** @var array<string, array{title: string, status: string, content: array<array-key, mixed>}>|null */
    private ?array $templates = null;

    /** @var array<string, ModuleEvent>|null */
    private ?array $events = null;

    /** @var list<Finding> */
    private array $findings = [];

    public function __construct(private readonly Directory $directory) {}

    /**
     * @param  array<array-key, mixed>  $content
     * @return list<Finding>
     */
    public function check(string $code, array $content): array
    {
        $this->findings = [];
        $steps = [];
        foreach ($content['steps'] ?? [] as $step) {
            $id = Expression::text($step['code'] ?? '');
            if (isset($steps[$id])) {
                $this->error($id, "Das Kürzel «{$id}» kommt mehrfach vor.");
            }
            $steps[$id] = $step;
        }
        $fields = array_values(array_map(fn (array $f): string => Expression::text($f['key'] ?? ''), $content['fields'] ?? []));
        if ($steps === []) {
            $this->error(null, 'Die Vorlage hat noch keine Schritte.');
        }
        foreach (['person' => 'Bezeichnung', 'stichtag' => 'Stichtag'] as $key => $label) {
            if (! in_array($key, $fields, true)) {
                $this->error(null, "Das Startfeld «{$key}» ({$label}) fehlt.");
            }
        }
        foreach ($steps as $id => $step) {
            $this->step((string) $id, $step, $steps, $fields, $code);
        }
        $this->triggers($content);

        return $this->findings;
    }

    /** @param  list<Finding>  $findings */
    public static function hasErrors(array $findings): bool
    {
        return array_any($findings, fn (Finding $f): bool => $f->isError);
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<array-key, array<string, mixed>>  $steps
     * @param  list<string>  $fields
     */
    private function step(string $id, array $step, array $steps, array $fields, string $code): void
    {
        $title = '«'.Expression::text($step['title'] ?? '').'»';
        $type = StepType::tryFrom(Expression::text($step['type'] ?? ''));
        if ($type === null) {
            $this->error($id, "{$title}: unbekannte Art.");

            return;
        }
        if (trim(Expression::text($step['title'] ?? '')) === '') {
            $this->error($id, 'Ein Schritt hat keine Bezeichnung.');
        }
        $role = Expression::text($step['role'] ?? '');
        $function = $this->directory->functions()->get($role);
        if ($function === null) {
            $this->error($id, "{$title}: keine verantwortliche Funktion.");
        } elseif (! $function->is_active) {
            $this->warning($id, "{$title}: Die Funktion {$function->name} ist nicht aktiv.");
        }
        $this->source($id, $title, $step);
        $ancestors = self::ancestors($steps, $id);
        foreach ($step['predecessors'] ?? [] as $predecessor) {
            $p = $steps[Expression::text($predecessor)] ?? null;
            if ($p === null) {
                $this->error($id, "{$title}: Den Vorgänger «".Expression::text($predecessor).'» gibt es nicht.');
            } elseif ((int) ($p['offset_days'] ?? 0) > (int) ($step['offset_days'] ?? 0)) {
                $this->warning($id, "{$title} (".self::offset($step).') ist früher fällig als sein Vorgänger «'.Expression::text($p['title'] ?? '').'» ('.self::offset($p).').');
            }
        }
        if (in_array($id, $ancestors, true)) {
            $this->error($id, "{$title}: Kreis in der Reihenfolge. Der Schritt hängt von sich selbst ab.");
        }
        if ($type === StepType::Call) {
            $this->call($id, $title, $step, $steps, $fields, $ancestors);
        } elseif (($step['operation'] ?? null) !== null) {
            $this->error($id, "{$title}: Nur die Art «Aufruf an Modul» ruft einen Vorgang auf.");
        } elseif ((bool) ($step['automatic'] ?? false)) {
            $this->warning($id, "{$title}: Nur Aufrufe an Module laufen automatisch.");
        }
        if ($type === StepType::Decision && count(array_filter($step['options'] ?? [], fn (mixed $o): bool => trim(Expression::text($o)) !== '')) < 2) {
            $this->error($id, "{$title}: Eine Entscheidung braucht mindestens zwei Möglichkeiten.");
        }
        if ($type === StepType::Form) {
            $this->form($id, $title, $step['form_fields'] ?? []);
        }
        if ($type === StepType::Subprocess) {
            $this->subprocess($id, $title, $step, $code);
        }
        $this->responsibility($id, $title, $step, $role);
        $this->condition($id, $title, $step, $steps, $fields, $ancestors);
    }

    /** @param  array<string, mixed>  $step */
    private function source(string $id, string $title, array $step): void
    {
        $source = trim(Expression::text($step['source'] ?? ''));
        if ($source === '') {
            $this->error($id, "{$title}: Die Quellenangabe fehlt.");
        } elseif (str_contains($source, self::TO_VERIFY)) {
            $this->warning($id, "{$title}: Die Quelle ist noch zu prüfen.");
        }
        if (($step['deadline_type'] ?? '') === 'statutory' && preg_match('/§|Art\./', $source) !== 1) {
            $this->error($id, "{$title}: Eine gesetzliche Frist braucht den Paragrafen bzw. Artikel in der Quelle.");
        }
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<array-key, array<string, mixed>>  $steps
     * @param  list<string>  $fields
     * @param  list<string>  $ancestors
     */
    private function call(string $id, string $title, array $step, array $steps, array $fields, array $ancestors): void
    {
        $operation = $this->directory->operation(Expression::text($step['operation'] ?? ''));
        if ($operation === null) {
            $this->error($id, "{$title}: Der Vorgang fehlt oder ist nicht im Register.");

            return;
        }
        foreach ($operation->parameters as $name) {
            $name = Expression::text($name);
            if (trim(Expression::text($step['parameters'][$name] ?? '')) === '') {
                $this->error($id, "{$title}: Die Angabe «{$name}» für {$operation->operation_key} fehlt.");
            }
        }
        foreach (array_diff(array_keys($step['parameters'] ?? []), array_map(Expression::text(...), $operation->parameters)) as $name) {
            $this->error($id, "{$title}: Die Angabe «{$name}» gehört nicht zu {$operation->operation_key}. Bitte entfernen, das Modul braucht sie nicht.");
        }
        foreach ($step['parameters'] ?? [] as $value) {
            preg_match_all('/\{([^}]+)\}/', Expression::text($value), $matches);
            foreach ($matches[1] as $key) {
                $this->placeholder($id, $title, trim($key), $steps, $fields, $ancestors);
            }
        }
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $steps
     * @param  list<string>  $fields
     * @param  list<string>  $ancestors
     */
    private function placeholder(string $id, string $title, string $key, array $steps, array $fields, array $ancestors): void
    {
        if (preg_match(Expression::REFERENCE_DATE, $key) === 1) {
            return;
        }
        if (! str_contains($key, '.')) {
            if (! in_array($key, $fields, true)) {
                $this->error($id, "{$title}: Der Platzhalter {{$key}} ist kein Startfeld.");
            }

            return;
        }
        [$from, $field] = explode('.', $key, 2);
        if (! isset($steps[$from]) || ! in_array($field, $this->resultFields($steps[$from]), true)) {
            $this->error($id, "{$title}: Der Schritt «{$from}» liefert kein «{$field}».");
        } elseif (! in_array($from, $ancestors, true)) {
            $this->warning($id, "{$title}: nutzt das Ergebnis von «".Expression::text($steps[$from]['title'] ?? '').'», ist aber nicht danach eingeplant.');
        }
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<array-key, array<string, mixed>>  $steps
     * @param  list<string>  $fields
     * @param  list<string>  $ancestors
     */
    private function condition(string $id, string $title, array $step, array $steps, array $fields, array $ancestors): void
    {
        $condition = $step['condition'] ?? null;
        $field = Expression::text($condition['field'] ?? '');
        if ($field === '') {
            return;
        }
        if (! Expression::refersToStep($condition)) {
            if (! in_array($field, $fields, true)) {
                $this->error($id, "{$title}: Die Bedingung nutzt das unbekannte Startfeld «{$field}».");
            }

            return;
        }
        [$from, $key] = explode('.', $field, 2);
        $origin = $steps[$from] ?? null;
        if ($origin === null || ! in_array($key, $this->resultFields($origin), true)) {
            $this->error($id, "{$title}: Die Bedingung nutzt «{$field}», diesen Wert liefert kein Schritt.");
        } elseif (! in_array($from, $ancestors, true)) {
            $this->error($id, "{$title}: Die Bedingung hängt von «".Expression::text($origin['title'] ?? '').'» ab, der Schritt ist aber nicht danach eingeplant.');
        } elseif ($key === 'choice' && ($condition['op'] ?? '=') === '=' && ! in_array($condition['value'] ?? '', $origin['options'] ?? [], true)) {
            $this->warning($id, "{$title}: «".Expression::text($condition['value'] ?? '').'» ist keine Möglichkeit von «'.Expression::text($origin['title'] ?? '').'».');
        }
    }

    /** @param  array<array-key, array<string, mixed>>  $fields */
    private function form(string $id, string $title, array $fields): void
    {
        if ($fields === []) {
            $this->error($id, "{$title}: Das Formular hat noch keine Felder. Sie stehen unter «Angaben».");
        }
        $keys = array_map(fn (array $f): string => Expression::text($f['key'] ?? ''), $fields);
        foreach (array_unique(array_diff_assoc($keys, array_unique($keys))) as $key) {
            $this->error($id, "{$title}: Der Platzhalter «{$key}» kommt im Formular mehrfach vor.");
        }
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'choice' && ($field['options'] ?? []) === []) {
                $this->error($id, "{$title}: Die Auswahl «".Expression::text($field['label'] ?? '').'» hat keine Werte.');
            }
        }
    }

    /** @param  array<string, mixed>  $step */
    private function subprocess(string $id, string $title, array $step, string $code): void
    {
        $sub = Expression::text($step['sub_template'] ?? '');
        $template = $this->templates()[$sub] ?? null;
        if ($template === null) {
            $this->error($id, "{$title}: Die Vorlage für den Unterprozess fehlt.");

            return;
        }
        if ($sub === $code || in_array($code, $this->reachable($sub), true)) {
            $this->error($id, "{$title}: Der Unterprozess ruft diese Vorlage wieder auf (Kreis).");
        }
        if ($template['status'] !== 'released') {
            $this->warning($id, "{$title}: Der Unterprozess «{$template['title']}» ist noch nicht freigegeben.");
        }
    }

    /** @param  array<string, mixed>  $step */
    private function responsibility(string $id, string $title, array $step, string $role): void
    {
        $number = Expression::text($step['responsibility_number'] ?? '');
        if ($number === '') {
            return;
        }
        $task = $this->directory->responsibility($number);
        if ($task === null) {
            $this->warning($id, "{$title}: Die Nummer {$number} fehlt im Funktionendiagramm.");

            return;
        }
        $competence = Expression::text($task->assignments[$role]['competence'] ?? '');
        if (preg_match('/[EV]/', $competence) !== 1) {
            $lead = array_keys(array_filter($task->assignments, fn (mixed $a): bool => is_array($a) && str_contains(Expression::text($a['competence'] ?? ''), 'V')));
            $this->warning($id, "{$title}: Laut Funktionendiagramm {$number} hat {$this->directory->name($role)} «".($competence ?: '–').'»; die Verantwortung liegt bei '.($lead === [] ? 'niemandem' : $this->directory->names(array_map(strval(...), $lead))).'.');
        }
    }

    /** @param  array<array-key, mixed>  $content */
    private function triggers(array $content): void
    {
        foreach ($content['triggers'] ?? [] as $trigger) {
            $type = Expression::text($trigger['type'] ?? '');
            if ($type === 'planner_date') {
                if (Expression::text($trigger['series_key'] ?? '') === '') {
                    $this->error(null, 'Auslöser: Die Terminreihe aus EduKSX-Planner fehlt.');
                }
            } elseif ($type === 'run_completed') {
                if (! isset($this->templates()[Expression::text($trigger['template'] ?? '')])) {
                    $this->error(null, 'Auslöser: Die Vorlage des vorausgehenden Ablaufs fehlt.');
                }
            } elseif ($type === 'module_event') {
                $this->events ??= ModuleEvent::query()->get()->keyBy('event_key')->all();
                $event = $this->events[Expression::text($trigger['module_event'] ?? '')] ?? null;
                if ($event === null) {
                    $this->error(null, 'Auslöser: Das Ereignis ist nicht im Register.');

                    continue;
                }
                $delivered = [...array_column($event->payload_fields, 'key'), ...array_keys($event->fixed_values)];
                $missing = array_column(array_filter($content['fields'] ?? [], fn (array $f): bool => ! in_array($f['key'] ?? '', $delivered, true)), 'label');
                if ($missing !== []) {
                    $this->warning(null, "Auslöser «{$event->title}» liefert nicht: ".implode(', ', $missing).'. Es gilt die Vorgabe der Vorlage.');
                }
            } else {
                $this->error(null, 'Auslöser: unbekannte Art.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $step
     * @return list<string>
     */
    public function resultFields(array $step): array
    {
        $type = StepType::tryFrom(Expression::text($step['type'] ?? ''));

        return match ($type) {
            StepType::Call => array_values(array_map(Expression::text(...), $this->directory->operation(Expression::text($step['operation'] ?? ''))->results ?? [])),
            StepType::Form => array_values(array_map(fn (array $f): string => Expression::text($f['key'] ?? ''), $step['form_fields'] ?? [])),
            default => $type?->resultFields() ?? [],
        };
    }

    /**
     * Alle Schritte, die vor einem Schritt liegen; enthält ihn selbst, wenn die Reihenfolge einen Kreis hat.
     *
     * @param  array<array-key, array<string, mixed>>  $steps
     * @return list<string>
     */
    public static function ancestors(array $steps, string $id): array
    {
        $seen = [];
        $open = array_map(Expression::text(...), $steps[$id]['predecessors'] ?? []);
        while ($open !== []) {
            $next = array_pop($open);
            if (! isset($seen[$next])) {
                $seen[$next] = true;
                array_push($open, ...array_map(Expression::text(...), $steps[$next]['predecessors'] ?? []));
            }
        }

        return array_map(strval(...), array_keys($seen));
    }

    /** @return list<string> Vorlagen, die über Unterprozesse aufgerufen werden, auch indirekt */
    private function reachable(string $code): array
    {
        $seen = [];
        $open = [$code];
        while ($open !== []) {
            foreach ($this->templates()[array_pop($open)]['content']['steps'] ?? [] as $step) {
                $sub = Expression::text($step['sub_template'] ?? '');
                if ($sub !== '' && ($step['type'] ?? '') === StepType::Subprocess->value && ! isset($seen[$sub])) {
                    $seen[$sub] = true;
                    $open[] = $sub;
                }
            }
        }

        return array_map(strval(...), array_keys($seen));
    }

    /** @return array<string, array{title: string, status: string, content: array<array-key, mixed>}> */
    private function templates(): array
    {
        return $this->templates ??= Template::query()->where('status', '!=', 'archived')->get(['id', 'code', 'title', 'status', 'content'])
            ->mapWithKeys(fn (Template $t): array => [$t->code => ['title' => $t->title, 'status' => $t->status, 'content' => $t->content]])->all();
    }

    /** @param  array<string, mixed>  $step */
    private static function offset(array $step): string
    {
        return Dates::offset((int) ($step['offset_days'] ?? 0));
    }

    private function error(?string $step, string $text): void
    {
        $this->findings[] = new Finding(true, $step, $text);
    }

    private function warning(?string $step, string $text): void
    {
        $this->findings[] = new Finding(false, $step, $text);
    }
}
