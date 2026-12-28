<?php

namespace App\Http\Controllers;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\Expression;
use App\Engine\StepType;
use App\Http\Requests\TemplateContent;
use App\Models\FlowModule;
use App\Models\LegalSource;
use App\Models\ModuleOperation;
use App\Models\ResponsibilityTask;
use App\Models\Template;
use App\Models\TemplateReview;
use App\Models\TemplateVersion;
use App\Presentation\TemplateView;
use App\Templates\Statistics;
use App\Templates\Steering;
use App\Templates\TemplateDiff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    public function __construct(private readonly Permissions $permissions, private readonly TemplateView $view, private readonly Steering $steering, private readonly ActiveFunction $function, private readonly Statistics $statistics) {}

    public function index(Request $request): Response
    {
        $archived = $request->query('stand') === 'archiviert';

        return Inertia::render('templates/index', [
            'archived' => $archived,
            'templates' => $this->summaries($archived),
            'statistics' => $this->permissions->seesStatistics() ? $this->figuresByCode() : null,
            'groups' => Template::query()->distinct()->orderBy('template_group')->pluck('template_group'),
        ]);
    }

    public function show(Request $request, Template $template, Directory $directory): Response
    {
        $modules = FlowModule::query()->orderBy('name')->get();
        $versions = $this->view->versions($template);

        return Inertia::render('templates/show', [
            'template' => $this->view->detail($template),
            'versions' => $versions,
            'local_changes' => $template->origin_base === null ? null : TemplateDiff::steps($template->origin_base['steps'] ?? [], $template->content['steps'] ?? []),
            'comparison' => $this->comparison($template, $request),
            'statistics' => $this->permissions->seesStatistics() ? $this->figures($template, $request) : null,
            'reviews' => TemplateReview::query()->where('template_id', $template->id)->orderByDesc('reviewed_on')->get(['id', 'reviewed_on', 'outcome', 'remark', 'occasion'])->toArray(),
            'options' => [
                'functions' => $this->view->functions(),
                'types' => array_map(fn (StepType $t): array => ['value' => $t->value, 'label' => $t->label()], StepType::cases()),
                'operations' => $directory->operations()->where('is_active', true)->map(fn (ModuleOperation $o): array => ['key' => $o->operation_key, 'title' => $o->title, 'module' => $modules->firstWhere('id', $o->module_id)->name ?? '?', 'parameters' => $o->parameters, 'results' => $o->results, 'response_type' => $o->response_type])->values(),
                'responsibilities' => ResponsibilityTask::query()->orderBy('number')->get()->map(fn (ResponsibilityTask $r): array => ['number' => $r->number, 'title' => $r->title, 'assignments' => array_map(fn (mixed $a): string => Expression::text($a['competence'] ?? ''), $r->assignments)]),
                'templates' => $this->view->titles('templates'), 'events' => $this->view->titles('events'), 'series' => $this->view->titles('series'),
                'sources' => LegalSource::query()->orderBy('code')->get(['code', 'title', 'url'])->toArray(),
                'categories' => Steering::CATEGORIES, 'protection' => Steering::PROTECTION,
            ],
        ]);
    }

    /** @return array<string, mixed> Kennzahlen der Vorlage; ohne Werte, wenn es zu wenige Abläufe sind */
    private function figures(Template $template, Request $request): array
    {
        $period = Statistics::period($request->query('zeitraum'));

        return ['period' => $period, 'minimum' => Statistics::MINIMUM, 'figures' => $this->statistics->figures($period, $template->id)[$template->id] ?? null];
    }

    /** @return object Kürzel der Vorlage → Kennzahlen der letzten 12 Monate */
    private function figuresByCode(): object
    {
        $figures = $this->statistics->figures(Statistics::period(Statistics::RECENT));

        return (object) Template::query()->whereIn('id', array_keys($figures))->pluck('id', 'code')->map(fn (string $id): array => $figures[$id])->all();
    }

    /**
     * Unterschiede zwischen zwei Fassungen; Vorgabe: letzte freigegebene Fassung bzw. die davor gegen den aktuellen Stand.
     *
     * @return array<string, mixed>
     */
    private function comparison(Template $template, Request $request): array
    {
        $stored = TemplateVersion::query()->where('template_id', $template->id)->orderByDesc('version_number')->get()->keyBy(fn (TemplateVersion $v): string => (string) $v->version_number);
        $choices = ['aktuell' => "Aktueller Stand (Version {$template->version_number}".($template->status === 'draft' ? ', Entwurf)' : ')')]
            + $stored->map(fn (TemplateVersion $v): string => "Version {$v->version_number}")->all()
            + ($template->origin_base === null ? [] : ['standard' => "EduKSX-Standard {$template->origin_version} (Basis)"]);
        $steps = fn (string $key): array => match ($key) {
            'aktuell' => $template->content['steps'] ?? [],
            'standard' => $template->origin_base['steps'] ?? [],
            default => $stored[$key]->content['steps'] ?? [],
        };
        $pick = fn (string $name, string $default): string => isset($choices[$request->string($name)->toString()]) ? $request->string($name)->toString() : $default;
        $older = $stored->keys()->first(fn (int|string $v): bool => (int) $v < $template->version_number);
        $from = $pick('von', $older === null ? 'aktuell' : (string) $older);
        $to = $pick('nach', 'aktuell');

        return ['from' => $from, 'to' => $to, 'choices' => array_map(fn (int|string $k, string $label): array => ['value' => (string) $k, 'label' => $label], array_keys($choices), $choices), 'diff' => TemplateDiff::steps($steps($from), $steps($to))];
    }

    public function store(Request $request): RedirectResponse
    {
        $this->permissions->authorize('templates.edit');
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'group' => ['required', 'string', 'max:80']]);

        return redirect()->route('templates.show', $this->steering->create($data['title'], $data['group'])->code)->with('status', 'Der Entwurf ist angelegt.');
    }

    public function content(Request $request, Template $template): RedirectResponse
    {
        $this->permissions->authorize('templates.edit');
        $template->assertLockVersion($request->input('lock_version'));
        $this->steering->saveContent($template, TemplateContent::validate($request->array('content')));

        return back()->with('status', 'Gespeichert.');
    }

    public function process(Request $request, Template $template): RedirectResponse
    {
        $this->permissions->authorize('steering');
        $template->assertLockVersion($request->input('lock_version'));
        $template->fill($request->validate([
            'title' => ['required', 'string', 'max:200'], 'template_group' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string', 'max:1000'],
            'process_number' => ['nullable', 'string', 'max:40'],
            'process_category' => ['required', Rule::in(array_keys(Steering::CATEGORIES))],
            'protection_need' => ['required', Rule::in(array_keys(Steering::PROTECTION))],
            'review_interval_months' => ['nullable', 'integer', 'between:1,60'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'], 'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'process_documents' => ['nullable', 'string', 'max:1000'],
        ]))->save();

        return back()->with('status', 'Das Prozessblatt ist gespeichert.');
    }

    public function act(Request $request, Template $template, string $action): RedirectResponse
    {
        $this->permissions->authorize(match ($action) {
            'release' => 'templates.release', 'review' => 'steering', default => 'templates.edit',
        });
        $reason = fn (): string => $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']])['reason'];
        switch ($action) {
            case 'release':
                $template->assertLockVersion($request->input('lock_version'));
                $this->steering->release($template, $reason(), $this->function->actingAs());
                app(Engine::class)->tick();

                return back()->with('status', "Version {$template->version_number} ist freigegeben. Laufende Abläufe bleiben auf ihrer Version.");
            case 'copy':
                $copy = $this->steering->copy($template, $request->validate(['title' => ['required', 'string', 'max:200']])['title']);

                return redirect()->route('templates.show', $copy->code)->with('status', 'Die Kopie ist als Entwurf angelegt.');
            case 'discard':
                $this->steering->discardDraft($template);

                return back()->with('status', 'Der Entwurf ist verworfen. Es gilt die freigegebene Fassung.');
            case 'archive':
                $this->steering->archive($template);

                return back()->with('status', 'Die Vorlage ist archiviert. Laufende Abläufe gehen weiter.');
            case 'restore':
                $this->steering->restore($template);

                return back()->with('status', 'Die Vorlage ist wieder aktiv.');
            default:
                $data = $request->validate(['outcome' => ['required', 'in:unchanged,change_needed'], 'remark' => ['nullable', 'required_if:outcome,change_needed', 'string', 'max:1000']]);
                $this->steering->review($template, $data['outcome'], $data['remark'] ?? null);

                return back()->with('status', 'Das Review ist erfasst.');
        }
    }

    public function map(): Response
    {
        return Inertia::render('templates/map', ['templates' => $this->summaries(false), 'categories' => Steering::CATEGORIES]);
    }

    public function reviews(): Response
    {
        return Inertia::render('templates/reviews', ['templates' => $this->summaries(false), 'categories' => Steering::CATEGORIES]);
    }

    public function library(): Response
    {
        $mine = Template::query()->get()->keyBy('code');
        $entries = [];
        foreach ($this->steering->library() as $code => $standard) {
            $template = $mine->get($code);
            $plan = $template === null ? null : $this->steering->updatePlan($template, $standard);
            if ($template === null || $plan !== null) {
                unset($plan['steps']);
                $entries[] = ['code' => $code, 'title' => $standard['title'], 'group' => $standard['template_group'], 'description' => $standard['description'], 'version' => $standard['version_number'], 'note' => $standard['note'] ?? null, 'steps' => count($standard['content']['steps']), 'local_version' => $template?->version_number, 'base_version' => $template?->origin_version, 'plan' => $plan];
            }
        }
        $adapted = $mine->filter(fn (Template $t): bool => $t->origin_base !== null && ! TemplateDiff::isEmpty(TemplateDiff::steps($t->origin_base['steps'] ?? [], $t->content['steps'] ?? [])));

        return Inertia::render('templates/library', [
            'entries' => $entries,
            'adapted' => $adapted->map(fn (Template $t): array => ['code' => $t->code, 'title' => $t->title, 'base_version' => $t->origin_version])->values(),
        ]);
    }

    public function adopt(string $code): RedirectResponse
    {
        $this->permissions->authorize('templates.edit');

        return redirect()->route('templates.show', $this->steering->adopt($code)->code)->with('status', 'Als Entwurf übernommen. Lokale Anpassungen sind unverändert.');
    }

    /** @return list<array<string, mixed>> */
    private function summaries(bool $archived): array
    {
        return array_values(Template::query()->where('status', $archived ? '=' : '!=', 'archived')->orderBy('template_group')->orderBy('title')->get()->map($this->view->summary(...))->all());
    }
}
