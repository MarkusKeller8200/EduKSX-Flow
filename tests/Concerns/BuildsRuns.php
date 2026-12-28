<?php

namespace Tests\Concerns;

use App\Engine\ActingAs;
use App\Engine\Engine;
use App\Engine\RunStarter;
use App\Engine\RunState;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\TemplateCatalog;

/** Erfundene Vorlagen und Abläufe für Tests des Motors. */
trait BuildsRuns
{
    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function step(string $code, array $more = []): array
    {
        return ['code' => $code, 'title' => "Schritt {$code}", 'role' => 'SV', 'offset_days' => 0, 'type' => 'task', ...$more];
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, mixed>>  $triggers
     * @param  list<array<string, mixed>>  $fields  weitere Startfelder nebst Name und Stichtag
     */
    private function template(string $code, array $steps, array $triggers = [], array $fields = []): void
    {
        $content = ['reference_date_label' => 'Stichtag', 'fields' => [['key' => 'person', 'label' => 'Name', 'type' => 'text', 'options' => [], 'required' => true], ['key' => 'stichtag', 'label' => 'Stichtag', 'type' => 'date', 'options' => [], 'required' => true], ...$fields], 'steps' => $steps, 'triggers' => $triggers, 'process_owners' => []];
        $template = Template::query()->create(['code' => $code, 'version_number' => 1, 'title' => "Vorlage {$code}", 'template_group' => 'Test', 'status' => 'released', 'process_category' => 'support', 'protection_need' => 'normal', 'origin' => 'own', 'content' => $content]);
        TemplateVersion::query()->create(['template_id' => $template->id, 'version_number' => 1, 'title' => $template->title, 'released_at' => now(), 'change_reason' => 'Test', 'content' => $content]);
        app(TemplateCatalog::class)->flush();
    }

    /** @param  list<array<string, mixed>>  $steps */
    private function start(array $steps): RunState
    {
        $this->template('test', $steps);

        return $this->startTemplate('test');
    }

    private function startTemplate(string $code): RunState
    {
        $template = app(TemplateCatalog::class)->find($code);
        $this->assertNotNull($template);

        return app(Engine::class)->apply(fn (): RunState => app(RunStarter::class)->create($template, ['person' => 'Lea Muster', 'stichtag' => Dates::add(Today::date(), 30)]));
    }

    /** @param  array<string, string>  $input */
    private function finish(RunState $state, string $code, array $input = [], string $function = 'SV'): void
    {
        app(Engine::class)->apply(function () use ($state, $code, $input, $function): void {
            $fresh = RunState::load($state->run->fresh() ?? $state->run);
            app(Engine::class)->execute($fresh, $fresh->steps[$code], new ActingAs($function, "Person {$function}"), $input);
            $fresh->save();
        });
    }

    /** @return array<string, string> */
    private function statuses(RunState $state): array
    {
        return RunState::load($state->run)->steps->map(fn ($s): string => $s->status)->all();
    }
}
