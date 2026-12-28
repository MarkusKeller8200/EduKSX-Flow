<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\ResponsibilityChecker;
use App\Models\CatalogEntry;
use App\Models\ResponsibilityTask;
use App\Models\Template;
use App\Presentation\TemplateView;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Funktionendiagramm (FLW-F-14, 45): Kompetenz je Aufgabe und Funktion, mit Hinweisen auf Auffälligkeiten. */
class ResponsibilityController extends Controller
{
    public function __construct(private readonly Permissions $permissions, private readonly Directory $directory) {}

    public function index(TemplateView $view, ResponsibilityChecker $checker): Response
    {
        $uses = $this->uses();

        return Inertia::render('responsibilities', [
            'tasks' => ResponsibilityTask::query()->orderBy('number')->get()->map(fn (ResponsibilityTask $t): array => ['id' => $t->id, 'number' => $t->number, 'title' => $t->title, 'task_area' => $t->task_area, 'assignments' => (object) $t->assignments, 'lock_version' => $t->lock_version, 'uses' => $uses[$t->number] ?? [], 'findings' => $checker->check($t)]),
            'functions' => $view->functions(),
            'competences' => CatalogEntry::query()->where('catalog', 'competence')->orderBy('position')->get(['code', 'name', 'description', 'tooltip', 'color', 'is_active'])->toArray(),
            'areas' => CatalogEntry::query()->where('catalog', 'task_area')->orderBy('position')->get(['code', 'name'])->toArray(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->permissions->authorize('responsibilities.edit');
        ResponsibilityTask::query()->create($this->validated($request, null));

        return back()->with('status', 'Die Aufgabe ist erfasst.');
    }

    public function update(Request $request, ResponsibilityTask $task): RedirectResponse
    {
        $this->permissions->authorize('responsibilities.edit');
        $task->assertLockVersion($request->input('lock_version'));
        $task->update($this->validated($request, $task));

        return back()->with('status', 'Gespeichert.');
    }

    public function destroy(ResponsibilityTask $task): RedirectResponse
    {
        $this->permissions->authorize('responsibilities.edit');
        if (($this->uses()[$task->number] ?? []) !== []) {
            return back()->withErrors(['action' => 'Vorlagen verweisen auf diese Aufgabe. Sie lässt sich nicht löschen.']);
        }
        $task->delete();

        return back()->with('status', 'Die Aufgabe ist gelöscht.');
    }

    /** @return array<string, list<string>> Nummer → Vorlagen */
    private function uses(): array
    {
        $uses = [];
        foreach (Template::query()->where('status', '!=', 'archived')->orderBy('title')->get() as $template) {
            foreach (array_unique(array_filter(array_column($template->content['steps'] ?? [], 'responsibility_number'))) as $number) {
                $uses[$number][] = $template->title;
            }
        }

        return $uses;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?ResponsibilityTask $task): array
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20', 'regex:/^[0-9]+(\.[0-9]+)*$/', Rule::unique('responsibility_tasks')->where('organization_id', Organization::id())->ignore($task?->id)],
            'title' => ['required', 'string', 'max:200'],
            'task_area' => ['nullable', 'string', 'max:20'],
            'assignments' => ['present', 'array', 'max:60'],
            // Kürzel mit Instanz: «E», «V/I», «E1/V»
            'assignments.*.competence' => ['required', 'string', 'max:20', 'regex:/^\(?[A-Z]+[0-9]?\)?(\/\(?[A-Z]+[0-9]?\)?)*$/'],
            'assignments.*.amount_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'assignments.*.valid_until' => ['nullable', 'date_format:Y-m-d'],
            'assignments.*.condition' => ['nullable', 'string', 'max:200'],
            'assignments.*.scope' => ['nullable', 'string', 'max:200'],
            'assignments.*.four_eyes' => ['nullable', 'boolean'],
            'assignments.*.collective' => ['nullable', 'boolean'],
            'assignments.*.delegable' => ['nullable', 'boolean'],
        ], ['assignments.*.competence.regex' => 'Kompetenz: Kürzel wie «E», «V/I» oder «E1».'], ['assignments.*.competence' => 'Kompetenz', 'assignments.*.amount_limit' => 'Betragsgrenze']);
        $data['assignments'] = array_map(fn (array $a): array => array_filter($a, fn (mixed $v): bool => $v !== null && $v !== ''), array_intersect_key($data['assignments'], $this->directory->functions()->all()));

        return $data;
    }
}
