<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\Triggers;
use App\Models\ModuleEvent;
use App\Models\Template;
use App\Models\TriggerEvent;
use App\Presentation\RunQuery;
use App\Presentation\TemplateView;
use App\Support\Today;
use App\Templates\TemplateCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Auslöser und Auslöseprotokoll (FLW-F-21, 30); Ereignisse von Hand nur in der Simulation. */
class TriggerController extends Controller
{
    public function index(TemplateView $view, TemplateCatalog $catalog, Directory $directory, RunQuery $query, Permissions $permissions): Response
    {
        $subscribed = [];
        foreach ($catalog->withTrigger('module_event') as [$template, $trigger]) {
            $subscribed[$trigger['module_event']][] = ['code' => $template->code, 'title' => $template->title];
        }
        $visible = array_map(fn ($s): string => $s->run->id, [...$query->active(), ...$query->ended()]);
        $all = $permissions->seesAllRuns();

        return Inertia::render('triggers', [
            'simulation' => Today::simulationEnabled(),
            'events' => ModuleEvent::query()->orderBy('title')->get()->map(fn (ModuleEvent $e): array => ['key' => $e->event_key, 'title' => $e->title, 'type' => $e->event_type, 'module' => $directory->module($e->module_id)->name ?? '?', 'fields' => $e->payload_fields, 'templates' => $subscribed[$e->event_key] ?? []]),
            'triggers' => Template::query()->where('status', '!=', 'archived')->orderBy('title')->get()->flatMap(fn (Template $t): array => array_map(fn (array $trigger): array => ['code' => $t->code, 'title' => $t->title, 'status' => $t->status, 'text' => $view->trigger($trigger)], $t->content['triggers'] ?? []))->values(),
            // Das Protokoll nennt Personen: nur Einträge zu Abläufen, die die Funktion sieht
            'log' => TriggerEvent::query()->orderByDesc('id')->limit(200)->get()->filter(fn (TriggerEvent $e): bool => $all || $e->run_id === null || in_array($e->run_id, $visible, true))->map(fn (TriggerEvent $e): array => ['id' => $e->id, 'day' => $e->day, 'source' => $e->source, 'template' => $view->titles('templates')[$e->template_code ?? ''] ?? null, 'outcome' => $e->outcome, 'text' => $e->text, 'run_id' => $e->run_id])->values(),
        ]);
    }

    public function fire(Request $request, ModuleEvent $event, Engine $engine, Triggers $triggers, Permissions $permissions): RedirectResponse
    {
        abort_unless(Today::simulationEnabled(), 404);
        $permissions->authorize('triggers.fire');
        $data = $request->validate(['data' => ['array'], 'data.*' => ['nullable', 'string', 'max:200']])['data'] ?? [];
        $runs = $engine->apply(fn (): array => $triggers->moduleEvent($event, array_filter($data, is_string(...))));

        return back()->with('status', match (count($runs)) {
            0 => 'Das Ereignis hat keinen neuen Ablauf gestartet, siehe Auslöseprotokoll.', 1 => "Ablauf {$runs[0]->number} gestartet.", default => count($runs).' Abläufe gestartet.',
        });
    }
}
