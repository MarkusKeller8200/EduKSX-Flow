<?php

namespace App\Http\Controllers;

use App\Access\ActiveFunction;
use App\Engine\Engine;
use App\Engine\RunState;
use App\Engine\Triggers;
use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Wahl der aktiven Funktion und Testtag der Simulation. */
class SessionController extends Controller
{
    public function function(Request $request, ActiveFunction $function): RedirectResponse
    {
        abort_unless($function->choose($request->string('code')->toString()), 403);

        return redirect('/');
    }

    /** Tage vorspulen oder zur nächsten Frist springen; nur ausserhalb der Produktion. */
    public function day(Request $request, Settings $settings, Engine $engine, Triggers $triggers): RedirectResponse
    {
        abort_unless(Today::simulationEnabled(), 404);
        $mode = $request->validate(['step' => ['required', 'in:1,7,next,reset']])['step'];
        $day = match ($mode) {
            'reset' => '',
            'next' => $this->nextDeadline() ?? Dates::add(Today::date(), 1),
            default => Dates::add(Today::date(), (int) $mode),
        };
        $settings->set([Today::SETTING => $day], (string) $request->user()?->getAuthIdentifier());
        $engine->apply(fn () => $triggers->plannerDates());

        return back()->with('status', $day === '' ? 'Es gilt wieder der echte Tag.' : 'Testtag: '.Dates::display($day).'.');
    }

    private function nextDeadline(): ?string
    {
        $today = Today::date();
        $days = [];
        foreach (RunState::loadMany(Run::query()->where('status', 'running')->get()) as $state) {
            foreach ($state->steps->filter(fn (RunStep $s): bool => ! in_array($s->status, RunState::CLOSED, true)) as $step) {
                $days[] = $state->dueOn($step);
            }
        }
        $days = array_filter($days, fn (string $d): bool => $d > $today);

        return $days === [] ? null : min($days);
    }
}
