<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Support\BaseData;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** «Schulsozialarbeit» als Funktion, auch in schon angelegten Vorlagen ohne Ablauf (Entscheid 2026-12-24). */
final class SchoolSocialWorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_templates_receive_the_value_and_used_or_changed_ones_stay(): void
    {
        app(BaseData::class)->install();
        $this->assertContains('Schulsozialarbeit', $this->choices('onboarding'));
        $this->assertNotContains('Schulsozialarbeit', $this->choices('prov'));
        foreach (Template::query()->get() as $template) {   // Stand vor der Änderung
            DB::table('templates')->where('id', $template->id)->update(['content' => $this->stripped($template->content)]);
            foreach (TemplateVersion::query()->where('template_id', $template->id)->get() as $version) {
                DB::table('template_versions')->where('id', $version->id)->update(['content' => $this->stripped($version->content)]);
            }
        }
        app(DemoData::class)->install();
        $used = Run::query()->pluck('template_code')->all();
        $this->assertContains('onboarding', $used);
        DB::table('templates')->where('code', 'pakm')->update(['content' => str_replace('Hausdienst', 'Hauswartung', (string) DB::table('templates')->where('code', 'pakm')->value('content'))]);

        (require database_path('migrations/2026_12_24_000300_add_school_social_work_to_unused_templates.php'))->up();

        $this->assertContains('Schulsozialarbeit', $this->choices('mutation'));
        $this->assertContains('Schulsozialarbeit', $this->choices('ictap'));
        $version = TemplateVersion::query()->where('template_id', Template::query()->where('code', 'ictap')->firstOrFail()->id)->firstOrFail();
        $this->assertStringContainsString('Schulsozialarbeit', (string) json_encode($version->content));
        foreach (['onboarding', 'pakm', 'prov'] as $code) {
            $this->assertNotContains('Schulsozialarbeit', $this->choices($code), $code);
        }
    }

    /** @return list<string> */
    private function choices(string $code): array
    {
        return array_column(Template::query()->where('code', $code)->firstOrFail()->content['fields'], 'options', 'key')['funktion'];
    }

    /** @param  array<string, mixed>  $content */
    private function stripped(array $content): string
    {
        return str_replace(',"Schulsozialarbeit"', '', (string) json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
