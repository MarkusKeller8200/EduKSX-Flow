<?php

namespace App\Http\Controllers\Api;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Models\TriggerEvent;
use App\Presentation\RunQuery;
use App\Presentation\TemplateView;
use App\Templates\Steering;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateApiController extends Controller
{
    public function __construct(private readonly TemplateView $view, private readonly Permissions $permissions) {}

    public function index(Request $request): JsonResponse
    {
        return new JsonResponse(CursorPagination::paginate(Template::query()->where('status', '!=', 'archived'), $request, ['title', 'code'], 'title', $this->view->summary(...)), 200, ETag::privateHeaders());
    }

    public function show(Template $template): JsonResponse
    {
        return $this->respond($template);
    }

    /** Knoten und Kanten des Ablaufbilds (FLW-F-08). */
    public function diagram(Template $template): JsonResponse
    {
        $nodes = $edges = [];
        foreach ($template->content['steps'] ?? [] as $step) {
            $nodes[] = ['code' => $step['code'], 'title' => $step['title'], 'type' => $step['type'], 'function' => $step['role'], 'offset_days' => $step['offset_days'], 'conditional' => ($step['condition'] ?? null) !== null];
            foreach ($step['predecessors'] ?? [] as $from) {
                $edges[] = ['from' => $from, 'to' => $step['code']];
            }
        }

        return new JsonResponse(['data' => ['nodes' => $nodes, 'edges' => $edges]], 200, ETag::privateHeaders());
    }

    public function release(Request $request, Template $template, Steering $steering, ActiveFunction $function): JsonResponse
    {
        $this->permissions->authorize('templates.release');
        ETag::requireMatch($request, $template);
        $steering->release($template, $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']])['reason'], $function->actingAs());

        return $this->respond($template);
    }

    public function copy(Request $request, Template $template, Steering $steering): JsonResponse
    {
        $this->permissions->authorize('templates.edit');
        $copy = $steering->copy($template, $request->validate(['title' => ['required', 'string', 'max:200']])['title']);

        return $this->respond($copy, 201)->header('Location', "/api/v1/templates/{$copy->code}");
    }

    public function sourceChange(Request $request, Steering $steering): JsonResponse
    {
        $this->permissions->authorize('steering');
        $data = $request->validate(['source' => ['required', 'string', 'exists:sources,code'], 'type' => ['required', 'in:'.implode(',', array_keys(Steering::CHANGE_TYPES))], 'valid_from' => ['nullable', 'date_format:Y-m-d'], 'passage' => ['nullable', 'string', 'max:60'], 'remark' => ['nullable', 'string', 'max:500']]);

        return new JsonResponse(['data' => ['affected_templates' => $steering->sourceChanged($data['source'], $data['type'], $data['valid_from'] ?? null, $data['remark'] ?? null, $data['passage'] ?? null)]], 201, ETag::privateHeaders());
    }

    public function triggerEvents(Request $request, RunQuery $query): JsonResponse
    {
        $events = TriggerEvent::query();
        if (! $this->permissions->seesAllRuns()) {
            $events->whereIn('run_id', array_map(fn ($s): string => $s->run->id, [...$query->active(), ...$query->ended()]));
        }

        return new JsonResponse(CursorPagination::paginate($events, $request, ['id'], '-id', fn (TriggerEvent $e): array => ['id' => $e->event_id, 'day' => $e->day, 'source' => $e->source, 'template' => $e->template_code, 'run_id' => $e->run_id, 'outcome' => $e->outcome, 'text' => $e->text]), 200, ETag::privateHeaders());
    }

    private function respond(Template $template, int $status = 200): JsonResponse
    {
        return ETag::withModel(new JsonResponse(['data' => $this->view->detail($template)], $status, ETag::privateHeaders()), $template);
    }
}
