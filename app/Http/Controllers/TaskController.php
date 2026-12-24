<?php

namespace App\Http\Controllers;

use App\Access\ActiveFunction;
use App\Engine\Directory;
use App\Models\Notice;
use App\Models\Substitution;
use App\Presentation\RunQuery;
use App\Presentation\RunView;
use App\Presentation\TemplateView;
use App\Support\Today;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(RunQuery $query, RunView $view, ActiveFunction $function, Directory $directory, TemplateView $templates): Response
    {
        $code = $function->code();
        $today = Today::date();
        $current = Substitution::query()->where('valid_from', '<=', $today)->where('valid_until', '>=', $today)->get();
        $describe = fn (Substitution $s, string $who): array => ['name' => $directory->name($who), 'until' => $s->valid_until];

        return Inertia::render('tasks', [
            'tasks' => array_map(fn (array $p): array => $view->task($p[0], $p[1]), $query->myTasks()),
            'upcoming' => array_map(fn (array $p): array => $view->task($p[0], $p[1]), $query->upcoming(21)),
            'substituting' => $current->where('substitute_code', $code)->map(fn (Substitution $s): array => $describe($s, $s->function_code))->values()->all(),
            'absent' => $current->where('function_code', $code)->map(fn (Substitution $s): array => $describe($s, $s->substitute_code))->values()->all(),
            'notices' => $this->notices($query, $code),
            'functions' => $templates->functions(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function notices(RunQuery $query, ?string $code): array
    {
        return $code === null ? [] : array_values($query->notices($code)->orderByDesc('id')->limit(30)->get()->map(fn (Notice $n): array => ['id' => $n->id, 'day' => $n->day, 'text' => $n->text, 'run_id' => $n->run_id])->all());
    }
}
