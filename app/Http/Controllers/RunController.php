<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Access\Sites;
use App\Actions\RunCommands;
use App\Engine\Interventions;
use App\Engine\RunPreview;
use App\Engine\StepType;
use App\Http\Requests\StartInput;
use App\Models\JournalEntry;
use App\Models\OperationCall;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Models\RunStep;
use App\Presentation\RunQuery;
use App\Presentation\RunView;
use App\Presentation\TemplateView;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\ReleasedTemplate;
use App\Templates\TemplateCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RunController extends Controller
{
    /** Obergrenze je Sammelstart, damit der Motor andere Abläufe nicht lange aufhält */
    private const MAX_ENTRIES = 30;

    public function __construct(private readonly RunQuery $query, private readonly RunView $view, private readonly TemplateCatalog $catalog, private readonly RunCommands $commands, private readonly Permissions $permissions, private readonly Sites $sites) {}

    public function index(Request $request): Response
    {
        $ended = $request->query('stand') === 'beendet';

        return Inertia::render('runs/index', [
            'ended' => $ended,
            'runs' => array_map($this->view->summary(...), $ended ? $this->query->ended() : $this->query->active()),
        ]);
    }

    public function show(string $run, TemplateView $templates): Response
    {
        $state = $this->query->find($run);
        $model = $state->run;
        $template = $this->catalog->find($model->template_code);
        $parent = $model->parent_run_id === null ? null : Run::query()->find($model->parent_run_id);

        return Inertia::render('runs/show', [
            'run' => [
                ...$this->view->summary($state), 'cancel_reason' => $model->cancel_reason, 'process_owners' => $model->process_owners,
                'context' => $this->view->context($model, $state->fields()),
                'fields' => $state->isActive() && $this->permissions->mayIntervene($model) ? $state->fields() : [], 'values' => $model->context,
                'parent' => $parent === null ? null : ['id' => $parent->id, 'number' => $parent->number, 'title' => $parent->title],
                'can_intervene' => $state->isActive() && $this->permissions->mayIntervene($model),
            ],
            'sites' => $this->sites->choice(),
            'steps' => array_values($state->steps->map(fn (RunStep $s): array => $this->view->step($state, $s))->all()),
            'journal' => JournalEntry::query()->where('run_id', $model->id)->orderByDesc('id')->get(['id', 'day', 'actor_label', 'entry_type', 'text', 'reason'])->toArray(),
            'calls' => OperationCall::query()->where('run_id', $model->id)->orderByDesc('id')->get(['id', 'day', 'title', 'operation_key', 'parameters', 'status', 'response'])->toArray(),
            'functions' => $templates->functions(),
            'addable' => array_map(fn (StepType $t): array => ['value' => $t->value, 'label' => $t->label()], Interventions::ADDABLE),
        ]);
    }

    public function create(Request $request, ?string $code = null): Response
    {
        $this->permissions->authorize('runs.start');
        $template = $code === null ? null : $this->released($code);
        $date = $request->query('termin');
        $planner = is_string($date) ? PlannerDate::query()->where('is_cancelled', false)->find($date) : null;

        return Inertia::render('runs/create', [
            'templates' => array_values($this->catalog->released()->map(fn (ReleasedTemplate $t): array => ['code' => $t->code, 'title' => $t->title, 'group' => $t->group, 'description' => $t->description, 'steps' => count($t->steps())])->all()),
            'template' => $template === null ? null : [
                'code' => $template->code, 'title' => $template->title, 'version' => $template->version, 'description' => $template->description, 'fields' => $template->fields(),
                'sites' => $this->sites->choice(), 'defaults' => [...$template->defaults(), ...($planner === null ? [] : ['person' => $planner->title.' '.Dates::display($planner->occurs_on), 'stichtag' => $planner->occurs_on])],
                'dates' => $this->linkedDates($template), 'max_entries' => self::MAX_ENTRIES,
            ],
        ]);
    }

    /** Vorschau (FLW-F-09): speichert nichts. POST, damit Angaben zu Personen nicht in der Adresse stehen. */
    public function preview(Request $request, string $code, RunPreview $preview): JsonResponse
    {
        $this->permissions->authorize('runs.start');
        $template = $this->released($code);
        $context = array_intersect_key($request->array('context'), $template->defaults());

        return new JsonResponse($preview->build($template, array_filter($context, is_scalar(...))), 200, ['Cache-Control' => 'no-store, private']);
    }

    public function store(Request $request): RedirectResponse
    {
        $template = $this->released($request->string('template')->toString());
        $run = $this->commands->start($template, StartInput::validate($template, $request->array('context')), $request->boolean('confirm_duplicate'), $request->input('site'));

        return redirect()->route('runs.show', $run->id)->with('status', "Ablauf {$run->number} gestartet.");
    }

    /** Sammelstart (FLW-F-44) */
    public function storeMany(Request $request): RedirectResponse
    {
        $template = $this->released($request->string('template')->toString());
        $request->validate(['entries' => ['required', 'list', 'max:'.self::MAX_ENTRIES], 'entries.*.context' => ['required', 'array']], ['entries.max' => 'Höchstens '.self::MAX_ENTRIES.' Abläufe auf einmal starten.']);
        $entries = array_map(fn (array $entry): array => ['context' => $entry['context'], 'confirm_duplicate' => filter_var($entry['confirm_duplicate'] ?? false, FILTER_VALIDATE_BOOL)], array_values($request->array('entries')));
        $numbers = array_column($this->commands->startMany($template, $entries, $request->input('site')), 'number');

        return redirect()->route('runs.index')->with('status', count($numbers) === 1 ? "Ablauf {$numbers[0]} gestartet." : count($numbers)." Abläufe gestartet: {$numbers[0]} bis ".end($numbers).'.');
    }

    public function intervene(Request $request, string $run, string $action): RedirectResponse
    {
        $this->commands->run($this->query->find($run)->run, $action, $request->all());

        return back()->with('status', match ($action) {
            'pause' => 'Der Ablauf ist pausiert.', 'resume' => 'Der Ablauf läuft weiter.', 'cancel' => 'Der Ablauf ist abgebrochen.', 'reference-date' => 'Der Stichtag ist verschoben, die Fristen sind neu berechnet.', 'context' => 'Die Angaben sind berichtigt. Sie gelten für die offenen Schritte.', 'site' => 'Das Schulhaus ist geändert.', default => 'Der Schritt ist eingefügt.',
        });
    }

    public function step(Request $request, string $run, string $step, string $action): RedirectResponse
    {
        $this->commands->step($this->query->find($run)->run, $step, $action, $request->all());

        return back()->with('status', match ($action) {
            'completion' => 'Erledigt.', 'trigger' => 'Der Schritt ist ausgelöst.', 'confirmation' => 'Die Rückmeldung ist erfasst.', 'retry' => 'Der Schritt läuft erneut.', 'delegation' => 'Die Aufgabe ist delegiert.', 'revoke-delegation' => 'Die Delegation ist zurückgenommen.',
            'skip' => 'Der Schritt ist übersprungen.', 'role' => 'Die Zuständigkeit ist geändert.', default => 'Der Schritt ist wieder offen.',
        });
    }

    private function released(string $code): ReleasedTemplate
    {
        return $this->catalog->find($code) ?? abort(404);
    }

    /** @return list<array{id: string, title: string, occurs_on: string}> Termine aus EduKSX-Planner, die diese Vorlage auslösen */
    private function linkedDates(ReleasedTemplate $template): array
    {
        $series = array_column(array_filter($template->triggers(), fn (array $t): bool => $t['type'] === 'planner_date'), 'series_key');

        return $series === [] ? [] : array_values(PlannerDate::query()->whereIn('series_key', $series)->where('is_cancelled', false)->where('occurs_on', '>=', Today::date())->orderBy('occurs_on')->limit(12)->get()->map(fn (PlannerDate $d): array => ['id' => $d->id, 'title' => $d->title, 'occurs_on' => $d->occurs_on])->all());
    }
}
