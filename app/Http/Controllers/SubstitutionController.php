<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Models\Substitution;
use App\Presentation\TemplateView;
use App\Support\Today;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Stellvertretungen (FLW-F-32). Später liefert EduKSX-Staffing bzw. EduKSX-Time die Abwesenheiten. */
class SubstitutionController extends Controller
{
    public function __construct(private readonly Permissions $permissions, private readonly Directory $directory) {}

    public function index(TemplateView $view): Response
    {
        $today = Today::date();

        return Inertia::render('substitutions', [
            'substitutions' => Substitution::query()->orderByDesc('valid_until')->get()->map(fn (Substitution $s): array => [
                'id' => $s->id, 'function' => $s->function_code, 'function_name' => $this->directory->name($s->function_code), 'substitute' => $s->substitute_code, 'substitute_name' => $this->directory->name($s->substitute_code),
                'from' => $s->valid_from, 'until' => $s->valid_until, 'reason' => $s->reason, 'state' => $s->valid_until < $today ? 'past' : ($s->valid_from > $today ? 'planned' : 'current'),
            ]),
            'functions' => $view->functions(),
        ]);
    }

    public function store(Request $request, Engine $engine): RedirectResponse
    {
        $this->permissions->authorize('substitutions.edit');
        $active = Rule::in($this->directory->functions()->where('is_active', true)->keys()->all());
        $data = $request->validate([
            'function_code' => ['required', $active], 'substitute_code' => ['required', $active, 'different:function_code'],
            'valid_from' => ['required', 'date_format:Y-m-d'], 'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'reason' => ['nullable', 'string', 'max:200'],
        ], ['substitute_code.different' => 'Die Stellvertretung muss eine andere Funktion sein.'], ['function_code' => 'Abwesende Funktion', 'substitute_code' => 'Stellvertretung']);
        Substitution::query()->create($data);
        $this->directory->flush();
        $engine->tick();

        return back()->with('status', 'Die Stellvertretung ist erfasst.');
    }

    public function destroy(Substitution $substitution): RedirectResponse
    {
        $this->permissions->authorize('substitutions.edit');
        $substitution->delete();

        return back()->with('status', 'Die Stellvertretung ist gelöscht.');
    }
}
