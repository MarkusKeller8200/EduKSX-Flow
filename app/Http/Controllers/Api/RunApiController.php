<?php

namespace App\Http\Controllers\Api;

use App\Access\Permissions;
use App\Actions\RunCommands;
use App\Engine\RunPreview;
use App\Engine\RunState;
use App\Http\Controllers\Controller;
use App\Http\Requests\StartInput;
use App\Models\Run;
use App\Models\RunStep;
use App\Presentation\RunQuery;
use App\Presentation\RunView;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\TemplateCatalog;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Abläufe und Aufgaben der angemeldeten Person (openapi/flow-v1.json); dieselben Regeln wie die Oberfläche. */
class RunApiController extends Controller
{
    public function __construct(private readonly RunQuery $query, private readonly RunView $view, private readonly RunCommands $commands, private readonly TemplateCatalog $catalog) {}

    public function tasks(): JsonResponse
    {
        return $this->list(array_map(fn (array $p): array => $this->view->task($p[0], $p[1]), $this->query->myTasks()));
    }

    public function overview(Permissions $permissions): JsonResponse
    {
        abort_unless($permissions->seesAllRuns(), 403);
        $active = $this->query->active();
        $open = $this->query->tasks();

        return $this->private(['data' => [
            'active_runs' => count($active), 'paused_runs' => count(array_filter($active, fn (RunState $s): bool => $s->run->status === 'paused')),
            'open_steps' => count($open), 'overdue_steps' => count(array_filter($open, fn (array $p): bool => $this->view->isOverdue($p[0], $p[1]))), 'failed_steps' => count(array_filter($open, fn (array $p): bool => $p[1]->status === 'failed')),
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        return $this->list(array_map($this->view->summary(...), $request->query('status') === 'ended' ? $this->query->ended() : $this->query->active()));
    }

    public function show(string $run): JsonResponse
    {
        return $this->respond($this->query->find($run));
    }

    public function preview(Request $request, RunPreview $preview, Permissions $permissions): JsonResponse
    {
        $permissions->authorize('runs.start');
        $template = $this->catalog->find($request->string('template')->toString()) ?? abort(404);

        return $this->private(['data' => $preview->build($template, array_filter(array_intersect_key($request->array('context'), $template->defaults()), is_scalar(...)))]);
    }

    public function store(Request $request): JsonResponse
    {
        $template = $this->catalog->find($request->string('template')->toString()) ?? abort(404);
        $run = $this->commands->start($template, StartInput::validate($template, $request->array('context')), $request->boolean('confirm_duplicate'), $request->input('site'));

        return $this->respond(RunState::load($run->refresh()), 201)->header('Location', "/api/v1/runs/{$run->id}");
    }

    public function act(Request $request, string $run): JsonResponse
    {
        $model = $this->query->find($run)->run;
        ETag::requireMatch($request, $model);
        $this->commands->run($model, basename($request->path()), $request->all());

        return $this->respond($this->query->find($run));
    }

    public function step(Request $request, string $run, string $step): JsonResponse
    {
        $model = $this->query->find($run)->run;
        $this->commands->step($model, $step, basename($request->path()), $request->all());

        return $this->respond($this->query->find($run));
    }

    /** Fristen offener Schritte für EduKSX-Planner (FLW-F-41): ohne Bezeichnung des Ablaufs, denn sie nennt oft eine Person. */
    public function deadlines(Request $request): JsonResponse
    {
        $from = $request->query('from', Today::date());
        $until = $request->query('until', Dates::add(Today::date(), 90));
        if (! Dates::isValid($from) || ! Dates::isValid($until)) {
            throw ProblemException::common(422, 'validation_failed', 'from und until als JJJJ-MM-TT.');
        }
        $deadlines = [];
        foreach (RunState::loadMany(Run::query()->where('status', 'running')->orderBy('number')->get()) as $state) {
            foreach ($state->steps as $step) {
                $due = $state->dueOn($step);
                if (! in_array($step->status, RunState::CLOSED, true) && $due >= $from && $due <= $until) {
                    $deadlines[] = $this->deadline($state, $step, $due);
                }
            }
        }

        return $this->list($deadlines);
    }

    /** @return array<string, mixed> */
    private function deadline(RunState $state, RunStep $step, string $due): array
    {
        return ['id' => $step->id, 'run_id' => $state->run->id, 'run_number' => $state->run->number, 'site' => $state->run->site_code, 'template_title' => $state->run->title, 'step_title' => $step->title, 'due_on' => $due, 'deadline_type' => $step->deadline_type, 'function' => $step->delegated_to ?? $step->role_code, 'status' => $step->status];
    }

    private function respond(RunState $state, int $status = 200): JsonResponse
    {
        $steps = array_values($state->steps->map(fn (RunStep $s): array => $this->view->step($state, $s))->all());

        return ETag::withModel($this->private(['data' => [...$this->view->summary($state), 'steps' => $steps]], $status), $state->run);
    }

    /** @param  list<array<string, mixed>>  $items */
    private function list(array $items): JsonResponse
    {
        return $this->private(['data' => $items, 'meta' => ['total' => count($items)]]);
    }

    /** @param  array<string, mixed>  $body */
    private function private(array $body, int $status = 200): JsonResponse
    {
        return new JsonResponse($body, $status, ETag::privateHeaders());
    }
}
