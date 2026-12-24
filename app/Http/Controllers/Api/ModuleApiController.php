<?php

namespace App\Http\Controllers\Api;

use App\Actions\OperationReplies;
use App\Http\Controllers\Controller;
use App\Models\FlowModule;
use App\Models\ModuleEvent;
use App\Models\ModuleOperation;
use App\Models\OperationCall;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Zusammenarbeit mit anderen Modulen: Register melden, Aufrufe abholen und beantworten (nur mit Servicekonto). */
class ModuleApiController extends Controller
{
    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => FlowModule::query()->orderBy('name')->get()->map($this->present(...))->values()], 200, ETag::privateHeaders());
    }

    /** Register eines Moduls ersetzen: Was fehlt, wird deaktiviert, nie gelöscht, denn Vorlagen verweisen darauf. */
    public function register(Request $request, string $key): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'], 'purpose' => ['nullable', 'string', 'max:300'],
            'operations' => ['present', 'array', 'max:200'], 'operations.*.key' => ['required', 'string', 'max:100', "starts_with:{$key}.", 'distinct'], 'operations.*.title' => ['required', 'string', 'max:120'],
            'operations.*.parameters' => ['present', 'array', 'max:30'], 'operations.*.parameters.*' => ['string', 'max:60'], 'operations.*.results' => ['present', 'array', 'max:30'], 'operations.*.results.*' => ['string', 'max:60'], 'operations.*.response_type' => ['required', 'in:immediate,callback'],
            'events' => ['present', 'array', 'max:200'], 'events.*.key' => ['required', 'string', 'max:100', "starts_with:{$key}.", 'distinct'], 'events.*.title' => ['required', 'string', 'max:120'], 'events.*.event_type' => ['required', 'in:record_created,record_changed,status_changed'],
            'events.*.fields' => ['present', 'array', 'max:30'], 'events.*.fields.*.key' => ['required', 'string', 'max:40'], 'events.*.fields.*.label' => ['required', 'string', 'max:80'], 'events.*.fields.*.type' => ['required', 'in:text,number,date,choice'], 'events.*.fields.*.options' => ['nullable', 'array', 'max:50'],
        ]);
        $module = DB::transaction(function () use ($data, $key): FlowModule {
            $module = FlowModule::query()->updateOrCreate(['module_key' => $key], ['name' => $data['name'], 'purpose' => $data['purpose'] ?? null, 'is_reachable' => true]);
            ModuleOperation::query()->where('module_id', $module->id)->whereNotIn('operation_key', array_column($data['operations'], 'key'))->get()->each->update(['is_active' => false]);
            ModuleEvent::query()->where('module_id', $module->id)->whereNotIn('event_key', array_column($data['events'], 'key'))->get()->each->update(['is_active' => false]);
            foreach ($data['operations'] as $o) {
                ModuleOperation::query()->updateOrCreate(['operation_key' => $o['key']], ['module_id' => $module->id, 'title' => $o['title'], 'parameters' => $o['parameters'], 'results' => $o['results'], 'response_type' => $o['response_type'], 'is_active' => true]);
            }
            foreach ($data['events'] as $e) {
                $fields = array_map(fn (array $f): array => ['key' => $f['key'], 'label' => $f['label'], 'type' => $f['type'], 'options' => array_values($f['options'] ?? []), 'required' => true], $e['fields']);
                ModuleEvent::query()->updateOrCreate(['event_key' => $e['key']], ['module_id' => $module->id, 'title' => $e['title'], 'event_type' => $e['event_type'], 'payload_fields' => $fields, 'fixed_values' => [], 'is_active' => true]);
            }

            return $module;
        });

        return new JsonResponse(['data' => $this->present($module)], 200, ETag::privateHeaders());
    }

    /** Angaben zu einem Aufruf: Das Ereignis selbst nennt nur die Kennung (Plattform SP7). */
    public function call(string $call): JsonResponse
    {
        $model = OperationCall::query()->where('event_id', $call)->where('status', 'accepted')->first() ?? throw ProblemException::common(404, 'not_found', 'Diesen Aufruf gibt es nicht.');

        return new JsonResponse(['data' => ['call_id' => $model->event_id, 'operation' => $model->operation_key, 'parameters' => (object) $model->parameters, 'requested_at' => $model->occurred_at->utc()->toIso8601ZuluString()]], 200, ETag::privateHeaders());
    }

    public function callback(Request $request, OperationReplies $replies): Response
    {
        $data = $request->validate(['call_id' => ['required', 'uuid'], 'values' => ['required_without:error', 'array', 'max:30'], 'values.*' => ['nullable', 'string', 'max:500'], 'error' => ['nullable', 'string', 'max:200']]);
        ($data['error'] ?? null) !== null ? $replies->fail($data['call_id'], $data['error']) : $replies->succeed($data['call_id'], array_filter($data['values'], is_string(...)));

        return new Response('', 204, ETag::privateHeaders());
    }

    /** @return array<string, mixed> */
    private function present(FlowModule $module): array
    {
        return [
            'key' => $module->module_key, 'name' => $module->name, 'purpose' => $module->purpose,
            'operations' => ModuleOperation::query()->where('module_id', $module->id)->where('is_active', true)->orderBy('operation_key')->get()->map(fn (ModuleOperation $o): array => ['key' => $o->operation_key, 'title' => $o->title, 'parameters' => $o->parameters, 'results' => $o->results, 'response_type' => $o->response_type])->all(),
            'events' => ModuleEvent::query()->where('module_id', $module->id)->where('is_active', true)->orderBy('event_key')->get()->map(fn (ModuleEvent $e): array => ['key' => $e->event_key, 'title' => $e->title, 'event_type' => $e->event_type, 'fields' => $e->payload_fields])->all(),
        ];
    }
}
