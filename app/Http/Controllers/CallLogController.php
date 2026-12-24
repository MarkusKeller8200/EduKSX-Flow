<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\RunState;
use App\Models\OperationCall;
use App\Models\Run;
use App\Presentation\RunQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Aufrufprotokoll (FLW-F-13), nur zu Abläufen, die die aktive Funktion sieht. */
class CallLogController extends Controller
{
    public function __invoke(Request $request, RunQuery $query, Permissions $permissions): Response
    {
        $status = $request->query('status');
        $status = in_array($status, ['ok', 'accepted', 'callback', 'failed'], true) ? $status : null;
        $calls = OperationCall::query()->when($status !== null, fn ($q) => $q->where('status', $status))
            ->when(! $permissions->seesAllRuns(), fn ($q) => $q->whereIn('run_id', array_map(fn (RunState $s): string => $s->run->id, [...$query->active(), ...$query->ended()])))
            ->orderByDesc('id')->simplePaginate(50)->withQueryString();
        $numbers = Run::query()->whereIn('id', $calls->pluck('run_id'))->pluck('number', 'id');

        return Inertia::render('call-log', [
            'status' => $status,
            'calls' => $calls->through(fn (OperationCall $c): array => [...$c->only(['id', 'day', 'title', 'operation_key', 'parameters', 'status', 'response', 'run_id']), 'run' => $numbers[$c->run_id] ?? '']),
        ]);
    }
}
