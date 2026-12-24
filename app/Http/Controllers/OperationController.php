<?php

namespace App\Http\Controllers;

use App\Access\ActiveFunction;
use App\Models\FlowModule;
use App\Models\ModuleOperation;
use App\Models\Template;
use App\Support\Today;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Vorgangsregister der Module (FLW-F-05). */
class OperationController extends Controller
{
    public function index(): Response
    {
        $uses = [];
        foreach (Template::query()->where('status', '!=', 'archived')->get() as $template) {
            foreach ($template->content['steps'] ?? [] as $step) {
                if (($step['operation'] ?? null) !== null) {
                    $uses[$step['operation']] = ($uses[$step['operation']] ?? 0) + 1;
                }
            }
        }
        $operations = ModuleOperation::query()->orderBy('title')->get()->groupBy('module_id');

        return Inertia::render('operations', [
            'simulation' => Today::simulationEnabled(),
            'gateway' => config('flow.gateway'),
            'modules' => FlowModule::query()->orderBy('name')->get()->map(fn (FlowModule $m): array => ['id' => $m->id, 'name' => $m->name, 'purpose' => $m->purpose, 'reachable' => $m->is_reachable, 'operations' => ($operations[$m->id] ?? collect())->map(fn (ModuleOperation $o): array => ['key' => $o->operation_key, 'title' => $o->title, 'parameters' => $o->parameters, 'results' => $o->results, 'response_type' => $o->response_type, 'uses' => $uses[$o->operation_key] ?? 0])->values()]),
        ]);
    }

    /** Ausfall eines Moduls durchspielen (nur Simulation, Funktion ICT). */
    public function toggle(FlowModule $module, ActiveFunction $function): RedirectResponse
    {
        abort_unless(Today::simulationEnabled() && $function->code() === 'ICT', 403);
        $module->update(['is_reachable' => ! $module->is_reachable]);

        return back()->with('status', "EduKSX-{$module->name} ist in der Simulation ".($module->is_reachable ? 'wieder erreichbar.' : 'nicht erreichbar.'));
    }
}
