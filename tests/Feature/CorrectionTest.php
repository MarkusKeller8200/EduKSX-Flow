<?php

namespace Tests\Feature;

use App\Engine\RunState;
use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Angaben in einem laufenden Ablauf berichtigen (KONZEPT-FLOW E9). */
final class CorrectionTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->signIn();
    }

    public function test_conditions_are_judged_again_and_finished_steps_stay(): void
    {
        $run = $this->runWith();
        $this->assertSame(['a' => 'ready', 'b' => 'skipped', 'c' => 'ready', 'd' => 'ready'], $this->steps($run));
        $this->post("/ablaeufe/{$run->id}/schritte/d/skip", ['reason' => 'Nicht nötig'])->assertSessionHasNoErrors();

        $this->correct($run, ['funktion' => 'Hausdienst'])->assertSessionHasNoErrors();
        $this->assertSame(['a' => 'ready', 'b' => 'ready', 'c' => 'skipped', 'd' => 'skipped'], $this->steps($run));
        $entry = JournalEntry::query()->where('run_id', $run->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame('Angaben berichtigt: Funktion von Lehrperson auf Hausdienst.', $entry->text);
        $this->assertSame('Falsch erfasst', $entry->reason);
    }

    public function test_wrong_name_does_not_live_on_in_the_journal(): void
    {
        $run = $this->runWith();
        $this->correct($run, ['person' => 'Lea Beispiel'])->assertSessionHasNoErrors();
        $this->assertSame('Lea Beispiel', $run->refresh()->context['person']);
        $this->assertSame('Lehrperson', $run->context['funktion']);
        $entry = JournalEntry::query()->where('run_id', $run->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame('Angaben berichtigt: Name.', $entry->text);
        $this->post('/ablaeufe', ['template' => 'berichtigen', 'context' => $run->context])->assertSessionHasErrors();
    }

    public function test_values_are_checked_and_the_reference_date_stays(): void
    {
        $run = $this->runWith();
        $this->correct($run, ['funktion' => 'Pilotin'])->assertSessionHasErrors('context.funktion');
        $this->correct($run, ['person' => ''])->assertSessionHasErrors('context.person');
        $this->post("/ablaeufe/{$run->id}/context", ['context' => ['person' => 'X']])->assertSessionHasErrors('reason');
        $this->correct($run, ['stichtag' => '2031-01-01', 'fremd' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame(Dates::add(Today::date(), 30), $run->refresh()->reference_on);
        $this->assertSame($run->reference_on, $run->context['stichtag']);
        $this->assertArrayNotHasKey('fremd', $run->context);
        $this->assertSame(0, JournalEntry::query()->where('run_id', $run->id)->where('entry_type', 'intervention')->count());
    }

    public function test_executed_calls_are_named_and_the_subprocess_follows(): void
    {
        $this->template('kind', [$this->step('k')]);
        $run = $this->runWith([
            $this->step('a', ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'offset_days' => -60, 'parameters' => ['person' => '{person}', 'function' => 'x', 'from' => '{stichtag}']]),
            $this->step('u', ['type' => 'subprocess', 'sub_template' => 'kind']),
        ]);
        $child = Run::query()->where('parent_run_id', $run->id)->firstOrFail();
        $this->correct($run, ['person' => 'Lea Beispiel'])->assertSessionHasNoErrors();
        $this->assertSame('Lea Beispiel', $child->refresh()->context['person']);
        $this->assertSame(1, JournalEntry::query()->where('run_id', $child->id)->where('text', 'Angaben berichtigt: Name.')->count());
        $this->assertSame(1, OperationCall::query()->where('run_id', $run->id)->count());
        $this->assertStringContainsString('Schritt a', JournalEntry::query()->where('run_id', $run->id)->where('entry_type', 'compensation')->firstOrFail()->text);
        $this->assertSame(1, Notice::query()->where('text', 'like', 'Angaben berichtigt in%')->count());

        $this->post("/ablaeufe/{$run->id}/cancel", ['reason' => 'Test Ende']);
        $this->correct($run, ['person' => 'Nochmals Anders'])->assertSessionHasErrors();
    }

    /** @param  list<array<string, mixed>>|null  $steps */
    private function runWith(?array $steps = null): Run
    {
        $this->template('berichtigen', $steps ?? [
            $this->step('a'),
            $this->step('b', ['condition' => ['field' => 'funktion', 'op' => '=', 'value' => 'Hausdienst']]),
            $this->step('c', ['condition' => ['field' => 'funktion', 'op' => '=', 'value' => 'Lehrperson']]),
            $this->step('d'),
        ], fields: [['key' => 'funktion', 'label' => 'Funktion', 'type' => 'choice', 'options' => ['Lehrperson', 'Hausdienst'], 'required' => true]]);
        $this->post('/ablaeufe', ['template' => 'berichtigen', 'context' => ['person' => 'Lea Muster', 'funktion' => 'Lehrperson', 'stichtag' => Dates::add(Today::date(), 30)]])->assertSessionHasNoErrors();

        return Run::query()->where('template_code', 'berichtigen')->firstOrFail();
    }

    /**
     * @param  array<string, string>  $context
     * @return TestResponse<Response>
     */
    private function correct(Run $run, array $context): TestResponse
    {
        return $this->post("/ablaeufe/{$run->id}/context", ['reason' => 'Falsch erfasst', 'context' => $context]);
    }

    /** @return array<string, string> */
    private function steps(Run $run): array
    {
        return $this->statuses(RunState::load($run));
    }
}
