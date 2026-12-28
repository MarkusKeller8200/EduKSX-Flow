<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\TemplateVersion;
use App\Support\BaseData;
use App\Templates\Steering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Geklärte Quellen und Fristen im Startpaket und in bestehenden Vorlagen (FLW-P-01, Entscheide 2026-12-28). */
final class StandardUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const BEFORE = 'Geschäftsordnung (ZU PRÜFEN)';

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_only_the_municipal_rule_for_offers_is_still_open(): void
    {
        $open = [];
        foreach (BaseData::read('templates') as $template) {
            foreach ($template['content']['steps'] as $step) {
                if (str_contains($step['source'], 'ZU PRÜFEN')) {
                    $open[] = $step['code'];
                }
            }
        }
        $this->assertSame(['b2', 'hwb3'], $open);
    }

    public function test_unchanged_templates_get_a_new_version_and_adapted_ones_stay(): void
    {
        $this->older('sb', false);
        $this->older('zb', true);

        (require database_path('migrations/2026_12_28_000100_update_unchanged_standard_templates.php'))->up();

        $updated = $this->template('sb');
        $this->assertSame([2, 'released', 2], [$updated->version_number, $updated->status, $updated->origin_version]);
        $this->assertSame(30, $this->step($updated->content, 'sb7')['offset_days']);
        $versions = TemplateVersion::query()->where('template_id', $updated->id)->orderBy('version_number')->get();
        $this->assertSame([1, 2], $versions->pluck('version_number')->all());
        $this->assertSame(self::BEFORE, $this->step($versions[0]->content ?? [], 'sb7')['source'], 'Die alte Fassung bleibt für laufende Abläufe.');

        $adapted = $this->template('zb');
        $this->assertSame([1, 1], [$adapted->version_number, $adapted->origin_version]);
        $this->assertSame(self::BEFORE, $this->step($adapted->content, 'zb6')['source']);
        $steering = app(Steering::class);
        $this->assertNotNull($steering->updatePlan($adapted, $steering->library()['zb'] ?? []), 'Die Bibliothek bietet die Aktualisierung an.');
        $this->assertNull($steering->updatePlan($updated, $steering->library()['sb'] ?? []));
    }

    /** Stand vor der Klärung, auf Wunsch mit einer eigenen Anpassung der Schule */
    private function older(string $code, bool $adapted): void
    {
        $template = $this->template($code);
        $content = $template->content;
        foreach ($content['steps'] as &$step) {
            $step['source'] = self::BEFORE;
            $step['offset_days'] = min($step['offset_days'], 14);
        }
        unset($step);
        TemplateVersion::query()->where('template_id', $template->id)->firstOrFail()->fill(['version_number' => 1, 'content' => $content])->save();
        $template->fill(['version_number' => 1, 'origin_version' => 1, 'origin_base' => $content, 'content' => $content]);
        if ($adapted) {
            $content['steps'][0]['title'] = 'Eigener Titel';
            $template->content = $content;
        }
        $template->save();
    }

    private function template(string $code): Template
    {
        return Template::query()->where('code', $code)->firstOrFail();
    }

    /**
     * @param  array<array-key, mixed>  $content
     * @return array<string, mixed>
     */
    private function step(array $content, string $code): array
    {
        return collect($content['steps'])->firstWhere('code', $code) ?? [];
    }
}
