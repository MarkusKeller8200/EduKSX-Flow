<?php

namespace Tests\Feature;

use App\Engine\RunState;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Template;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\TemplateChecker;
use App\Templates\TemplateDiff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Schrittart «Formular» (KONZEPT-FLOW E4). */
final class FormStepTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    private const FIELDS = [
        ['key' => 'betrag', 'label' => 'Betrag', 'type' => 'number', 'options' => [], 'required' => true],
        ['key' => 'ab', 'label' => 'Gültig ab', 'type' => 'date', 'options' => [], 'required' => false],
        ['key' => 'art', 'label' => 'Art', 'type' => 'choice', 'options' => ['neu', 'Ersatz'], 'required' => true],
        ['key' => 'stichtag', 'label' => 'Bemerkung', 'type' => 'text', 'options' => [], 'required' => false],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->signIn();
    }

    public function test_answers_are_checked_and_serve_later_steps(): void
    {
        $run = $this->runForm();
        $url = "/ablaeufe/{$run->id}/schritte/f/completion";
        $this->post($url)->assertSessionHasErrors(['form.betrag', 'form.art']);
        $this->post($url, ['form' => ['betrag' => 'viel', 'ab' => '1.2.2030', 'art' => 'alt']])->assertSessionHasErrors(['form.betrag', 'form.ab', 'form.art']);
        $this->assertSame(['f' => 'ready', 'gross' => 'waiting', 'klein' => 'waiting', 'ruf' => 'waiting'], $this->statuses(RunState::load($run)));

        $this->post($url, ['form' => ['betrag' => '1200', 'ab' => '2030-02-01', 'art' => 'neu', 'fremd' => 'x']])->assertSessionHasNoErrors();
        $this->assertSame(['f' => 'done', 'gross' => 'ready', 'klein' => 'skipped', 'ruf' => 'done'], $this->statuses(RunState::load($run)));
        $steps = RunStep::query()->where('run_id', $run->id)->get()->keyBy('code');
        $this->assertEquals(['betrag' => '1200', 'ab' => '2030-02-01', 'art' => 'neu'], $steps['f']->result);
        $this->assertSame('neu 1200', $steps['ruf']->parameters['function'] ?? null);
        $this->get("/ablaeufe/{$run->id}")->assertOk()->assertSee('Betrag');
    }

    public function test_checker_and_comparison_know_the_fields(): void
    {
        $form = fn (array $fields): array => ['fields' => [['key' => 'person'], ['key' => 'stichtag']], 'steps' => [[...$this->step('f', ['type' => 'form', 'form_fields' => $fields]), 'source' => 'Test'], [...$this->step('g', ['predecessors' => ['f'], 'condition' => ['field' => 'f.betrag', 'op' => '>', 'value' => '5']]), 'source' => 'Test']]];
        $errors = fn (array $content): string => implode(' ', array_column(array_filter(app(TemplateChecker::class)->check('x', $content), fn ($f): bool => $f->isError), 'text'));
        $this->assertSame('', $errors($form(self::FIELDS)));
        $this->assertStringContainsString('noch keine Felder', $errors($form([])));
        $this->assertStringContainsString('diesen Wert liefert kein Schritt', $errors($form([])));
        $this->assertStringContainsString('mehrfach', $errors($form([self::FIELDS[0], self::FIELDS[0]])));
        $this->assertStringContainsString('hat keine Werte', $errors($form([self::FIELDS[0], [...self::FIELDS[2], 'options' => []]])));

        $changed = TemplateDiff::steps($form([self::FIELDS[0]])['steps'], $form([self::FIELDS[0], self::FIELDS[1]])['steps'])['changed'];
        $this->assertSame([['key' => 'form_fields', 'label' => 'Felder des Formulars', 'from' => 'Betrag (Pflicht)', 'to' => 'Betrag (Pflicht), Gültig ab']], $changed[0]['fields']);
    }

    public function test_fields_are_saved_with_the_template(): void
    {
        $this->post('/vorlagen/onboarding/copy', ['title' => 'Formular testen'])->assertSessionHasNoErrors();
        $template = Template::query()->where('title', 'Formular testen')->firstOrFail();
        $content = $template->content;
        $content['steps'][0] = [...$content['steps'][0], 'type' => 'form', 'operation' => null, 'parameters' => [], 'automatic' => false, 'form_fields' => self::FIELDS];
        $save = fn (array $content) => $this->put("/vorlagen/{$template->code}/inhalt", ['content' => $content, 'lock_version' => $template->refresh()->lock_version]);
        $save($content)->assertSessionHasNoErrors();
        $this->assertSame('betrag', $template->refresh()->content['steps'][0]['form_fields'][0]['key']);
        $this->assertSame([], $template->content['steps'][1]['form_fields']);
        $content['steps'][0]['form_fields'][0]['key'] = 'Grosser Betrag';
        $save($content)->assertSessionHasErrors('steps.0.form_fields.0.key');
    }

    public function test_migration_keeps_existing_steps(): void
    {
        $run = $this->runForm();
        $before = RunStep::query()->where('run_id', $run->id)->pluck('title', 'code')->all();
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        $this->assertSame('evidence', RunStep::query()->where('run_id', $run->id)->where('code', 'f')->value('step_type'));
        Artisan::call('migrate', ['--force' => true]);
        $this->assertSame($before, RunStep::query()->where('run_id', $run->id)->pluck('title', 'code')->all());
    }

    private function runForm(): Run
    {
        $this->template('formular', [
            $this->step('f', ['type' => 'form', 'form_fields' => self::FIELDS]),
            $this->step('gross', ['predecessors' => ['f'], 'condition' => ['field' => 'f.betrag', 'op' => '>', 'value' => '1000']]),
            $this->step('klein', ['predecessors' => ['f'], 'condition' => ['field' => 'f.betrag', 'op' => '<', 'value' => '1000']]),
            $this->step('ruf', ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'offset_days' => -60, 'predecessors' => ['f'], 'parameters' => ['person' => '{person}', 'function' => '{f.art} {f.betrag}', 'from' => '{f.ab}']]),
        ]);
        $this->post('/ablaeufe', ['template' => 'formular', 'context' => ['person' => 'Lea Muster', 'stichtag' => Dates::add(Today::date(), 30)]])->assertSessionHasNoErrors();

        return Run::query()->where('template_code', 'formular')->firstOrFail();
    }
}
