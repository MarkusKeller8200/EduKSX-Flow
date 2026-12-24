<?php

namespace App\Presentation;

use App\Engine\Directory;
use App\Engine\Expression;
use App\Models\ModuleEvent;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Support\Dates;
use App\Templates\Finding;
use App\Templates\Steering;
use App\Templates\TemplateChecker;
use Illuminate\Support\Collection;

/** Vorlagen für Oberfläche und API. */
final class TemplateView
{
    /** @var array<string, array<string, string>> */
    private array $titles = [];

    /** @var Collection<string, int>|null */
    private ?Collection $active = null;

    public function __construct(private readonly Directory $directory, private readonly TemplateChecker $checker) {}

    /** @return array<string, mixed> */
    public function summary(Template $template): array
    {
        $findings = $template->status === 'archived' ? [] : $this->checker->check($template->code, $template->content);
        $errors = count(array_filter($findings, fn (Finding $f): bool => $f->isError));
        $this->active ??= Run::query()->whereIn('status', ['running', 'paused'])->selectRaw('template_code, count(*) as total')->groupBy('template_code')->pluck('total', 'template_code');

        return [
            'code' => $template->code, 'title' => $template->title, 'group' => $template->template_group, 'version' => $template->version_number, 'status' => $template->status, 'description' => $template->description,
            'steps' => count($template->content['steps'] ?? []), 'active_runs' => (int) ($this->active[$template->code] ?? 0), 'errors' => $errors, 'warnings' => count($findings) - $errors,
            'triggers' => array_map($this->trigger(...), array_values($template->content['triggers'] ?? [])), 'process_number' => $template->process_number, 'process_category' => $template->process_category, 'protection_need' => $template->protection_need,
            'review' => ['state' => Steering::reviewState($template), 'next' => Steering::nextReview($template), 'last' => $template->last_review_on, 'interval' => $template->review_interval_months, 'reason' => $template->review_due_reason],
        ];
    }

    /** @return array<string, mixed> Vorlage mit Inhalt, Prozessblatt und Prüfung */
    public function detail(Template $template): array
    {
        return [
            ...$this->summary($template), 'lock_version' => $template->lock_version, 'content' => $template->content, 'findings' => array_map(fn (Finding $f): array => $f->toArray(), $template->status === 'archived' ? [] : $this->checker->check($template->code, $template->content)),
            'valid_from' => $template->valid_from, 'valid_until' => $template->valid_until, 'process_documents' => $template->process_documents, 'origin' => $template->origin, 'origin_version' => $template->origin_version,
            'released_on' => $template->released_at?->toDateString(), 'released_by' => $this->person($template->released_by_id),
        ];
    }

    /** @return list<array<string, mixed>> neuste Fassung zuerst */
    public function versions(Template $template): array
    {
        return array_values(TemplateVersion::query()->where('template_id', $template->id)->orderByDesc('version_number')->get()->map(fn (TemplateVersion $v): array => [
            'version' => $v->version_number, 'title' => $v->title, 'released_on' => $v->released_at->toDateString(), 'released_by' => $this->person($v->released_by_id), 'reason' => $v->change_reason, 'steps' => count($v->content['steps'] ?? []),
        ])->all());
    }

    /** @param  array<string, mixed>  $trigger */
    public function trigger(array $trigger): string
    {
        $offset = (int) ($trigger['offset_days'] ?? 0);

        return match ($trigger['type'] ?? '') {
            'module_event' => 'Ereignis: '.($this->titles('events')[$trigger['module_event'] ?? ''] ?? Expression::text($trigger['module_event'] ?? '')),
            'planner_date' => 'Termin aus EduKSX-Planner: '.($this->titles('series')[$trigger['series_key'] ?? ''] ?? Expression::text($trigger['label'] ?? $trigger['series_key'] ?? '')),
            'run_completed' => 'Abschluss von «'.($this->titles('templates')[$trigger['template'] ?? ''] ?? Expression::text($trigger['template'] ?? '')).'»',
            default => 'unbekannter Auslöser',
        }.($offset === 0 ? '' : ', Stichtag '.Dates::offset($offset));
    }

    /** @return list<array{code: string, name: string, group: string, external: bool, color: string|null}> aktive Funktionen für Auswahllisten */
    public function functions(): array
    {
        return array_values($this->directory->functions()->where('is_active', true)->map(fn ($f): array => ['code' => $f->code, 'name' => $f->name, 'group' => $f->function_group, 'external' => $f->is_external, 'color' => $f->color])->all());
    }

    /**
     * Bezeichnungen, je Anfrage einmal gelesen.
     *
     * @param  'events'|'series'|'templates'  $kind
     * @return array<string, string>
     */
    public function titles(string $kind): array
    {
        return $this->titles[$kind] ??= match ($kind) {
            'events' => ModuleEvent::query()->orderBy('title')->pluck('title', 'event_key')->all(),
            'series' => PlannerDate::query()->orderBy('occurs_on')->pluck('title', 'series_key')->all(),
            'templates' => Template::query()->orderBy('title')->pluck('title', 'code')->all(),
        };
    }

    private function person(?string $id): ?string
    {
        return $id === null ? null : (User::query()->find($id)->name ?? 'gelöschtes Konto');
    }
}
