<?php

namespace App\Templates;

use App\Engine\ActingAs;
use App\Engine\EngineError;
use App\Engine\Expression;
use App\Engine\Recorder;
use App\Models\SourceChange;
use App\Models\Template;
use App\Models\TemplateReview;
use App\Models\TemplateVersion;
use App\Outbox\Outbox;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prozesslenkung (KONZEPT-FLOW 3.6 und 3.8): Entwurf, Freigabe, Review, Bibliothek und Änderungen von Rechtsgrundlagen.
 * Laufende Abläufe arbeiten mit ihrer Kopie und bleiben von allem hier unberührt.
 */
final class Steering
{
    public const CATEGORIES = ['management' => 'Führungsprozess', 'core' => 'Kernprozess', 'support' => 'Supportprozess'];

    public const PROTECTION = ['normal' => 'normal', 'high' => 'hoch', 'very_high' => 'sehr hoch'];

    public const CHANGE_TYPES = ['new_version' => 'neue Fassung', 'validity' => 'geänderte Gültigkeit', 'repealed' => 'aufgehoben', 'renumbered' => 'Paragraf umnummeriert'];

    /** So viele Tage vor dem Termin gilt ein Review als «bald fällig». */
    public const REVIEW_SOON_DAYS = 30;

    public function __construct(private readonly TemplateChecker $checker, private readonly TemplateCatalog $catalog, private readonly Recorder $recorder, private readonly Outbox $outbox) {}

    public function create(string $title, string $group): Template
    {
        return Template::query()->create([
            'code' => $this->freeCode($title), 'version_number' => 1, 'title' => $title, 'template_group' => $group, 'status' => 'draft', 'process_category' => 'support', 'protection_need' => 'normal', 'review_interval_months' => 12, 'origin' => 'own',
            'content' => [
                'reference_date_label' => 'Stichtag',
                'fields' => [
                    ['key' => 'person', 'label' => 'Bezeichnung', 'type' => 'text', 'options' => [], 'required' => true],
                    ['key' => 'stichtag', 'label' => 'Stichtag', 'type' => 'date', 'options' => [], 'required' => true],
                ],
                'steps' => [], 'triggers' => [], 'process_owners' => ['SV', 'SL', 'SPr'],
            ],
        ]);
    }

    public function copy(Template $template, string $title): Template
    {
        return Template::query()->create([
            'code' => $this->freeCode($title), 'version_number' => 1, 'title' => $title, 'template_group' => $template->template_group, 'status' => 'draft', 'description' => $template->description,
            'process_category' => $template->process_category, 'protection_need' => $template->protection_need, 'review_interval_months' => $template->review_interval_months, 'origin' => 'derived',
            'content' => [...$template->content, 'triggers' => []],
        ]);
    }

    /**
     * Inhalt speichern. Eine freigegebene Vorlage wird dabei zum Entwurf der nächsten Version; die freigegebene Fassung gilt
     * weiter, bis die neue freigegeben ist.
     *
     * @param  array<array-key, mixed>  $content
     */
    public function saveContent(Template $template, array $content): void
    {
        if ($template->status === 'archived') {
            throw new EngineError('Eine archivierte Vorlage lässt sich nicht bearbeiten.');
        }
        $template->content = $content;
        if ($template->isDirty('content')) {
            $this->draft($template);
        }
        $template->save();
    }

    public function release(Template $template, string $reason, ActingAs $by): void
    {
        if ($template->status !== 'draft') {
            throw new EngineError('Nur ein Entwurf lässt sich freigeben.');
        }
        if (TemplateChecker::hasErrors($this->checker->check($template->code, $template->content))) {
            throw new EngineError('Die Prüfung zeigt noch Fehler. Bitte zuerst beheben.');
        }
        DB::transaction(function () use ($template, $reason, $by): void {
            $template->status = 'released';
            $template->released_at = now();
            $template->released_by_id = Auth::id() === null ? null : (string) Auth::id();
            $template->last_review_on ??= Today::date();
            $template->save();
            TemplateVersion::query()->create(['template_id' => $template->id, 'version_number' => $template->version_number, 'title' => $template->title, 'released_at' => now(), 'released_by_id' => Auth::id(), 'change_reason' => $reason, 'content' => $template->content]);
            $this->recorder->notify(['SV'], null, "«{$template->title}» Version {$template->version_number} freigegeben ({$by->label}).");
        });
        $this->catalog->flush();
    }

    /** Entwurf verwerfen: zurück zur letzten freigegebenen Fassung. */
    public function discardDraft(Template $template): void
    {
        $version = $this->latest($template);
        if ($template->status !== 'draft' || $version === null) {
            throw new EngineError('Es gibt keine freigegebene Fassung, zu der sich zurückkehren lässt.');
        }
        $template->fill(['content' => $version->content, 'title' => $version->title, 'version_number' => $version->version_number, 'status' => 'released'])->save();
        $this->catalog->flush();
    }

    public function archive(Template $template): void
    {
        $template->status = 'archived';
        $template->save();
        $this->catalog->flush();
    }

    public function restore(Template $template): void
    {
        if ($template->status !== 'archived') {
            throw new EngineError('Die Vorlage ist nicht archiviert.');
        }
        $latest = $this->latest($template);
        $template->status = $latest !== null && $latest->version_number === $template->version_number ? 'released' : 'draft';
        $template->save();
        $this->catalog->flush();
    }

    public function review(Template $template, string $outcome, ?string $remark): void
    {
        DB::transaction(function () use ($template, $outcome, $remark): void {
            TemplateReview::query()->create(['template_id' => $template->id, 'reviewed_on' => Today::date(), 'outcome' => $outcome, 'remark' => $remark, 'occasion' => $template->review_due_reason ?? 'periodisch']);
            $template->last_review_on = Today::date();
            $template->review_due_reason = null;
            $template->save();
            if ($outcome === 'change_needed') {
                $this->recorder->notify(['SV'], null, "Review «{$template->title}»: Anpassung nötig. {$remark}");
            }
        });
    }

    public static function nextReview(Template $template): ?string
    {
        if ($template->review_due_reason !== null) {
            return Today::date();
        }

        return $template->review_interval_months === null || $template->last_review_on === null ? null : Dates::addMonths($template->last_review_on, $template->review_interval_months);
    }

    /** @return 'due'|'soon'|'current'|'none' */
    public static function reviewState(Template $template): string
    {
        $next = self::nextReview($template);
        if ($next === null) {
            return 'none';
        }
        $days = Dates::between(Today::date(), $next);

        return $template->review_due_reason !== null || $days < 0 ? 'due' : ($days <= self::REVIEW_SOON_DAYS ? 'soon' : 'current');
    }

    // ---- Rechtsgrundlagen ------------------------------------------------------------------------------------------------

    /** Nennt die Quellenangabe diese Rechtsgrundlage (als ganzes Kürzel)? */
    public static function cites(string $code, string $source, ?string $passage = null): bool
    {
        if (preg_match('/(^|[\s(;,])'.preg_quote($code, '/').'(?=[\s§,;)]|$)/u', $source) !== 1) {
            return false;
        }

        return $passage === null || $passage === '' || preg_match('/(^|[\s(;,])'.preg_quote($code, '/').'[^;]*'.preg_quote($passage, '/').'(?!\d)/u', $source) === 1;
    }

    /**
     * Änderung einer Rechtsgrundlage: Review der betroffenen Vorlagen wird fällig, Prozessverantwortliche erhalten einen
     * Prüfauftrag (E21, E22). Mit Stelle nur, wenn ein Schritt sie zitiert; dieselbe Meldung aus Codex zählt nur einmal.
     *
     * @return list<string> Titel der betroffenen Vorlagen
     */
    public function sourceChanged(string $code, string $type, ?string $validFrom, ?string $remark, ?string $passage = null, ?string $codexEventId = null): array
    {
        if ($codexEventId !== null && SourceChange::query()->where('codex_event_id', $codexEventId)->exists()) {
            return [];
        }

        return DB::transaction(function () use ($code, $type, $validFrom, $remark, $passage, $codexEventId): array {
            SourceChange::query()->create(['source_code' => $code, 'change_type' => $type, 'valid_from' => $validFrom, 'remark' => $remark, 'reported_on' => Today::date(), 'codex_event_id' => $codexEventId]);
            $affected = [];
            $reason = "Rechtsgrundlage {$code}".($passage !== null && $passage !== '' ? " {$passage}" : '').' geändert ('.self::CHANGE_TYPES[$type].($validFrom === null ? '' : ', ab '.Dates::display($validFrom)).')';
            foreach (Template::query()->where('status', '!=', 'archived')->get() as $template) {
                if (! array_any($template->content['steps'] ?? [], fn (array $s): bool => self::cites($code, Expression::text($s['source'] ?? ''), $passage))) {
                    continue;
                }
                $affected[] = $template->title;
                $template->review_due_reason = $reason;
                $template->save();
                $this->outbox->put('flow.template.review_due', ['template' => $template->code, 'source' => $code]);
                $this->recorder->notify(array_map(Expression::text(...), $template->content['process_owners'] ?? []), null, "{$reason}: Bitte «{$template->title}» prüfen.");
            }

            return $affected;
        });
    }

    // ---- Bibliothek ------------------------------------------------------------------------------------------------------

    /** @return Collection<string, array<string, mixed>> Neuste Fassung jeder Vorlage des EduKSX-Standards nach Kürzel */
    public function library(): Collection
    {
        return collect([...BaseData::read('templates'), ...BaseData::read('library')])->sortBy('version_number')->keyBy('code');
    }

    /**
     * @param  array<string, mixed>  $standard
     * @return array<string, mixed>|null Abgleich mit einer neueren Fassung der Bibliothek; null = nichts Neues
     */
    public function updatePlan(Template $template, array $standard): ?array
    {
        if ($template->origin_base === null || (int) $standard['version_number'] <= (int) $template->origin_version) {
            return null;
        }

        return TemplateDiff::merge($template->origin_base['steps'] ?? [], $standard['content']['steps'], $template->content['steps'] ?? []);
    }

    public function adopt(string $code): Template
    {
        $standard = $this->library()->get($code) ?? throw new EngineError('Diese Vorlage gibt es in der Bibliothek nicht.');
        $template = Template::query()->where('code', $code)->first();
        if ($template === null) {
            return Template::query()->create([
                'code' => $code, 'version_number' => 1, 'title' => $standard['title'], 'template_group' => $standard['template_group'], 'status' => 'draft', 'description' => $standard['description'], 'process_category' => 'support', 'protection_need' => 'normal',
                'review_interval_months' => 12, 'last_review_on' => Today::date(), 'origin' => 'eduksx_standard', 'origin_version' => $standard['version_number'], 'origin_base' => $standard['content'],
                'content' => ['triggers' => [], 'process_owners' => ['SV', 'SL', 'SPr'], ...$standard['content']],
            ]);
        }
        $plan = $this->updatePlan($template, $standard) ?? throw new EngineError('Die Vorlage ist schon auf diesem Stand.');
        $template->content = [...$template->content, 'steps' => $plan['steps']];
        $template->origin_version = (int) $standard['version_number'];
        $template->origin_base = $standard['content'];
        $this->draft($template);
        $template->save();

        return $template;
    }

    private function draft(Template $template): void
    {
        if ($template->status === 'released') {
            $template->status = 'draft';
            $template->version_number++;
        }
    }

    private function latest(Template $template): ?TemplateVersion
    {
        return TemplateVersion::query()->where('template_id', $template->id)->orderByDesc('version_number')->first();
    }

    private function freeCode(string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'vorlage', 40, '');
        $code = $base;
        for ($n = 2; Template::query()->where('code', $code)->exists() || $this->library()->has($code); $n++) {
            $code = "{$base}-{$n}";
        }

        return $code;
    }
}
