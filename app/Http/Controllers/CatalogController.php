<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\Directory;
use App\Models\CatalogEntry;
use App\Models\EscalationRule;
use App\Models\FlowFunction;
use App\Models\FlowModel;
use App\Models\ResponsibilityTask;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Substitution;
use App\Models\Template;
use App\Models\User;
use App\Support\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Kataloge der Einstellungen (FLW-F-31): verwendete Einträge lassen sich nur deaktivieren, das Kürzel bleibt fest. */
class CatalogController extends Controller
{
    public const CATALOGS = ['kompetenzen' => 'Kompetenzen', 'funktionen' => 'Funktionen', 'aufgabenbereiche' => 'Aufgabenbereiche', 'schulhaeuser' => 'Schulhäuser', 'eskalation' => 'Eskalation'];

    /** Farbtöne der Oberfläche (VALUE_COLORS in @eduksx/ui) */
    public const COLORS = ['brand', 'slate', 'sky', 'cyan', 'teal', 'emerald', 'amber', 'orange', 'rose', 'violet', 'indigo', 'ci-violet', 'ci-orange', 'ci-blue'];

    public function __construct(private readonly Permissions $permissions, private readonly Directory $directory) {}

    public function index(string $catalog): Response
    {
        $used = $this->used($catalog);

        return Inertia::render('catalogs', [
            'catalog' => $catalog, 'title' => self::CATALOGS[$catalog],
            'entries' => $this->query($catalog)->get()->map(fn (FlowModel $e): array => [...$e->only(['id', 'code', 'name', 'description', 'tooltip', 'color', 'is_active', 'position', 'lock_version', 'function_group', 'superior_code', 'is_external', 'mailbox', 'deadline_type', 'level', 'offset_days', 'recipient', 'recipient_function', 'text']), 'used' => in_array((string) $e->getAttribute('code'), $used, true)]),
            'functions' => $this->directory->functions()->map(fn (FlowFunction $f): array => ['code' => $f->code, 'name' => $f->name, 'group' => $f->function_group])->values(),
        ]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        $this->permissions->authorize('catalogs.edit');
        $data = $this->validated($request, $catalog, null);
        match ($catalog) {
            'funktionen' => FlowFunction::query()->create([...$data, 'position' => (int) FlowFunction::query()->max('position') + 1]),
            'eskalation' => EscalationRule::query()->create($data),
            default => CatalogEntry::query()->create([...$data, 'catalog' => $this->key($catalog), 'data' => [], 'position' => (int) $this->query($catalog)->max('position') + 1]),
        };

        return back()->with('status', 'Der Eintrag ist erfasst.');
    }

    public function update(Request $request, string $catalog, string $id): RedirectResponse
    {
        $this->permissions->authorize('catalogs.edit');
        $entry = $this->query($catalog)->findOrFail($id);
        $entry->assertLockVersion($request->input('lock_version'));
        $entry->update($this->validated($request, $catalog, $entry));

        return back()->with('status', 'Gespeichert.');
    }

    public function destroy(string $catalog, string $id): RedirectResponse
    {
        $this->permissions->authorize('catalogs.edit');
        $entry = $this->query($catalog)->findOrFail($id);
        if (in_array((string) $entry->getAttribute('code'), $this->used($catalog), true)) {
            return back()->withErrors(['action' => 'Der Eintrag wird verwendet. Er lässt sich nur deaktivieren.']);
        }
        $entry->delete();

        return back()->with('status', 'Der Eintrag ist gelöscht.');
    }

    /** @return Builder<covariant FlowModel> */
    private function query(string $catalog): Builder
    {
        return match ($catalog) {
            'funktionen' => FlowFunction::query()->orderBy('position'),
            'eskalation' => EscalationRule::query()->orderBy('deadline_type')->orderBy('level'),
            default => CatalogEntry::query()->where('catalog', $this->key($catalog))->orderBy('position'),
        };
    }

    private function key(string $catalog): string
    {
        return ['kompetenzen' => 'competence', 'aufgabenbereiche' => 'task_area', 'schulhaeuser' => 'site'][$catalog];
    }

    /** @return list<string> Kürzel, auf die etwas verweist */
    private function used(string $catalog): array
    {
        $tasks = ResponsibilityTask::query()->get();
        if ($catalog === 'aufgabenbereiche') {
            return array_values(array_unique($tasks->pluck('task_area')->filter()->all()));
        }
        if ($catalog === 'kompetenzen') {
            preg_match_all('/[A-Z]+/', $tasks->flatMap(fn (ResponsibilityTask $t): array => array_column($t->assignments, 'competence'))->implode(' '), $matches);

            return array_values(array_unique($matches[0]));
        }
        if ($catalog === 'schulhaeuser') {
            return array_values(array_unique([...Run::query()->whereNotNull('site_code')->distinct()->pluck('site_code')->all(), ...User::query()->get()->flatMap(fn (User $u): array => $u->sites ?? [])->all()]));
        }
        if ($catalog === 'eskalation') {
            return [];
        }
        $codes = [...$tasks->flatMap(fn (ResponsibilityTask $t): array => array_map(strval(...), array_keys($t->assignments)))->all(), ...RunStep::query()->distinct()->pluck('role_code')->all(), ...User::query()->get()->flatMap(fn (User $u): array => $u->functions)->all(), ...FlowFunction::query()->whereNotNull('superior_code')->pluck('superior_code')->all(), ...Substitution::query()->pluck('function_code')->all(), ...Substitution::query()->pluck('substitute_code')->all()];
        foreach (Template::query()->get() as $template) {
            array_push($codes, ...($template->content['process_owners'] ?? []));
            foreach ($template->content['steps'] ?? [] as $step) {
                array_push($codes, $step['role'], ...($step['informed'] ?? []), ...($step['approval_roles'] ?? []));
            }
        }

        return array_values(array_unique($codes));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $catalog, ?FlowModel $entry): array
    {
        $table = ['funktionen' => 'functions', 'eskalation' => 'escalation_rules'][$catalog] ?? 'catalog_entries';
        $unique = Rule::unique($table)->where('organization_id', Organization::id());
        if ($table === 'catalog_entries') {
            $unique->where('catalog', $this->key($catalog));
        }
        $function = Rule::in($this->directory->functions()->keys()->all());

        return $request->validate([
            ...($entry === null ? ['code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9ÄÖÜäöü._-]+$/u', $unique]] : []),
            'tooltip' => ['nullable', 'string', 'max:200'], 'color' => ['nullable', Rule::in(self::COLORS)], 'is_active' => ['required', 'boolean'],
            ...match ($catalog) {
                'funktionen' => ['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500'], 'function_group' => ['required', 'string', 'max:80'], 'superior_code' => ['nullable', $function, Rule::notIn([$entry?->getAttribute('code')])], 'is_external' => ['required', 'boolean'], 'mailbox' => ['nullable', 'email', 'max:254', 'prohibited_if:is_external,true,1']],
                'eskalation' => ['deadline_type' => ['required', 'in:statutory,internal,recommendation'], 'level' => ['required', 'integer', 'between:1,9'], 'offset_days' => ['required', 'integer', 'between:-90,90'], 'recipient' => ['required', 'in:responsible,superior,management,function'], 'recipient_function' => ['nullable', 'required_if:recipient,function', $function], 'text' => ['required', 'string', 'max:200']],
                default => ['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500']],
            },
        ]);
    }
}
