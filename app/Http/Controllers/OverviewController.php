<?php

namespace App\Http\Controllers;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\RunState;
use App\Engine\StepType;
use App\Models\PlannerDate;
use App\Models\RunStep;
use App\Models\Template;
use App\Models\TriggerEvent;
use App\Presentation\RunQuery;
use App\Presentation\RunView;
use App\Presentation\TemplateView;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\Steering;
use Inertia\Inertia;
use Inertia\Response;

/** Übersicht für die aktive Funktion (FLW-F-34). */
class OverviewController extends Controller
{
    private const LIST = 6;

    public function __invoke(RunQuery $query, RunView $view, Engine $engine, Directory $directory, Permissions $permissions, ActiveFunction $function, TemplateView $templates): Response
    {
        $today = Today::date();
        $mine = $query->myTasks();
        $all = $query->tasks();
        $active = $query->active();
        $code = $function->code();
        $open = fn (RunStep $s): bool => ! in_array($s->status, RunState::CLOSED, true);
        $rows = fn (array $steps): array => array_map(fn (array $p): array => $view->task($p[0], $p[1]), array_slice($steps, 0, self::LIST));
        $overdue = array_filter($all, fn (array $p): bool => $view->isOverdue($p[0], $p[1]));

        $load = [];
        foreach ($query->steps(fn (RunState $r, RunStep $s): bool => $open($s) && Dates::between($today, $r->dueOn($s)) <= 30) as [, $step]) {
            foreach ($engine->actors($step) as $actor) {
                $load[$actor] = ($load[$actor] ?? 0) + 1;
            }
        }
        arsort($load);
        $reviews = $permissions->allows('steering')
            ? Template::query()->where('status', '!=', 'archived')->orderBy('title')->get()->filter(fn (Template $t): bool => in_array(Steering::reviewState($t), ['due', 'soon'], true))->map(fn (Template $t): array => ['code' => $t->code, 'title' => $t->title, 'state' => Steering::reviewState($t), 'next' => Steering::nextReview($t), 'reason' => $t->review_due_reason])->values()->all()
            : [];

        return Inertia::render('overview', [
            'counts' => [
                'mine' => count($mine),
                'mine_overdue' => count(array_filter($mine, fn (array $p): bool => $view->isOverdue($p[0], $p[1]))),
                'decisions' => count(array_filter($mine, fn (array $p): bool => $this->isDecision($p[1]))),
                'substituting' => count(array_filter($mine, fn (array $p): bool => ! in_array($code, $engine->actors($p[1]), true))),
                'active' => count($active),
                'paused' => count(array_filter($active, fn (RunState $s): bool => $s->run->status === 'paused')),
                'tasks' => count($all),
                'overdue' => count($overdue),
                'failed' => count(array_filter($all, fn (array $p): bool => $p[1]->status === 'failed')),
                'at_risk' => count($query->steps(fn (RunState $r, RunStep $s): bool => $view->deadline($r, $s) === 'at_risk')),
                'started_today' => TriggerEvent::query()->where('day', $today)->where('outcome', 'started')->count(),
            ],
            'mine' => $rows($mine),
            'decisions' => $rows(array_values(array_filter($mine, fn (array $p): bool => $this->isDecision($p[1])))),
            'escalations' => $rows($query->steps(fn (RunState $r, RunStep $s): bool => $open($s) && $s->escalation_levels !== [] && max($s->escalation_levels) >= 3)),
            'statutory' => $rows($query->steps(fn (RunState $r, RunStep $s): bool => $open($s) && $s->deadline_type === 'statutory' && $r->dueOn($s) >= $today && $r->dueOn($s) <= Dates::add($today, 30))),
            'failed' => $rows(array_values(array_filter($all, fn (array $p): bool => $p[1]->status === 'failed'))),
            'automatic' => $rows($query->steps(fn (RunState $r, RunStep $s): bool => $r->run->status === 'running' && $s->status === 'scheduled' && $r->dueOn($s) <= Dates::add($today, 7))),
            'load' => array_map(fn (string $c, int $n): array => ['code' => $c, 'name' => $directory->name($c), 'count' => $n], array_keys(array_slice($load, 0, 8)), array_values(array_slice($load, 0, 8))),
            'reviews' => array_slice($reviews, 0, self::LIST),
            'reviews_total' => count($reviews),
            'runs' => array_map($view->summary(...), array_slice($active, 0, 8)),
            'planner' => $this->plannerDates($templates),
        ]);
    }

    private function isDecision(RunStep $step): bool
    {
        return in_array($step->step_type, [StepType::Approval->value, StepType::Decision->value], true);
    }

    /** @return list<array<string, mixed>> nächste Termine aus EduKSX-Planner mit verknüpfter Vorlage */
    private function plannerDates(TemplateView $templates): array
    {
        $linked = [];
        foreach (Template::query()->where('status', '!=', 'archived')->get() as $template) {
            foreach ($template->content['triggers'] ?? [] as $trigger) {
                if ($trigger['type'] === 'planner_date') {
                    $linked[$trigger['series_key']][] = ['code' => $template->code, 'title' => $template->title];
                }
            }
        }

        return array_values(PlannerDate::query()->where('is_cancelled', false)->whereBetween('occurs_on', [Today::date(), Dates::add(Today::date(), 60)])->orderBy('occurs_on')->limit(self::LIST)->get()
            ->map(fn (PlannerDate $d): array => ['title' => $d->title, 'occurs_on' => $d->occurs_on, 'templates' => $linked[$d->series_key] ?? []])->all());
    }
}
