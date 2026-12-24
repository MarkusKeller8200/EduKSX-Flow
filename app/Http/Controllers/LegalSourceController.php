<?php

namespace App\Http\Controllers;

use App\Access\Permissions;
use App\Engine\Expression;
use App\Models\LegalSource;
use App\Models\SourceChange;
use App\Models\Template;
use App\Support\Organization;
use App\Templates\Steering;
use App\Templates\TemplateChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Rechtsgrundlagen (KONZEPT-FLOW 3.8): Verwendung, offene Quellen, neue Fassungen aus EduKSX-Codex, Änderungen melden. */
class LegalSourceController extends Controller
{
    public function __construct(private readonly Permissions $permissions, private readonly Steering $steering) {}

    public function index(): Response
    {
        $templates = Template::query()->where('status', '!=', 'archived')->orderBy('title')->get();
        $steps = [];
        foreach ($templates as $template) {
            foreach ($template->content['steps'] ?? [] as $step) {
                $steps[] = ['template' => $template->code, 'template_title' => $template->title, 'code' => $step['code'], 'title' => $step['title'], 'source' => Expression::text($step['source'] ?? '')];
            }
        }
        $changes = SourceChange::query()->orderByDesc('reported_on')->orderByDesc('created_at')->get();

        return Inertia::render('legal-sources', [
            'sources' => LegalSource::query()->orderBy('code')->get()->map(function (LegalSource $s) use ($steps, $templates, $changes): array {
                $uses = array_values(array_filter($steps, fn (array $step): bool => Steering::cites($s->code, $step['source'])));
                $version = Expression::text($s->codex['version'] ?? '');
                $published = Expression::text($s->codex['published_on'] ?? '');
                // neue Fassung: publiziert nach dem letzten Review und noch nicht als Änderung erfasst
                $outdated = $published === '' || $changes->contains(fn (SourceChange $c): bool => $c->source_code === $s->code && str_contains((string) $c->remark, $version)) ? [] : $templates
                    ->filter(fn (Template $t): bool => in_array($t->code, array_column($uses, 'template'), true) && ($t->last_review_on ?? '') < $published)->pluck('title')->values()->all();

                return ['id' => $s->id, 'code' => $s->code, 'title' => $s->title, 'url' => $s->url, 'codex' => $s->codex, 'steps' => count($uses), 'templates' => array_values(array_unique(array_column($uses, 'template_title'))), 'to_verify' => count(array_filter($uses, fn (array $u): bool => str_contains($u['source'], TemplateChecker::TO_VERIFY))), 'outdated' => $outdated];
            }),
            'steps' => $steps,
            'changes' => $changes->map(fn (SourceChange $c): array => ['id' => $c->id, 'code' => $c->source_code, 'type' => Steering::CHANGE_TYPES[$c->change_type], 'valid_from' => $c->valid_from, 'remark' => $c->remark, 'reported_on' => $c->reported_on]),
            'change_types' => Steering::CHANGE_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->permissions->authorize('steering');
        LegalSource::query()->create($this->validated($request, null));

        return back()->with('status', 'Die Quelle ist erfasst.');
    }

    public function update(Request $request, LegalSource $source): RedirectResponse
    {
        $this->permissions->authorize('steering');
        $source->update($this->validated($request, $source));

        return back()->with('status', 'Die Quelle ist gespeichert.');
    }

    public function change(Request $request, LegalSource $source): RedirectResponse
    {
        $this->permissions->authorize('steering');
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(Steering::CHANGE_TYPES))], 'valid_from' => ['nullable', 'date_format:Y-m-d'], 'passage' => ['nullable', 'string', 'max:60'], 'remark' => ['nullable', 'string', 'max:500']]);
        $affected = $this->steering->sourceChanged($source->code, $data['type'], $data['valid_from'] ?? null, $data['remark'] ?? null, $data['passage'] ?? null);

        return back()->with('status', count($affected) === 1 ? 'Erfasst. Bei 1 Vorlage ist das Review fällig.' : 'Erfasst. Bei '.count($affected).' Vorlagen ist das Review fällig.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?LegalSource $source): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('sources')->where('organization_id', $source->organization_id ?? Organization::id())->ignore($source?->id)],
            'title' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'string', 'max:250', 'starts_with:https://'],
        ]);
    }
}
