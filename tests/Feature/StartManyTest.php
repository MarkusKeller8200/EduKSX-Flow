<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use App\Models\JournalEntry;
use App\Models\Run;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Sammelstart: ein Ablauf je Eintrag, alle oder keiner (KONZEPT-FLOW E11). */
final class StartManyTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->signIn();
        $this->template('viele', [$this->step('a')], fields: [['key' => 'pensum', 'label' => 'Pensum', 'type' => 'number', 'options' => [], 'required' => true]]);
    }

    public function test_every_entry_becomes_a_run_of_its_own(): void
    {
        CatalogEntry::query()->create(['catalog' => 'site', 'code' => 'NORD', 'name' => 'Schulhaus Nord', 'data' => [], 'is_active' => true, 'position' => 1]);
        $this->begin([$this->entry('Lea Muster', 80), $this->entry('Kim Beispiel', 50)], 'NORD')
            ->assertSessionHasNoErrors()->assertRedirect('/ablaeufe')->assertSessionHas('status', '2 Abläufe gestartet: L0001 bis L0002.');

        $runs = Run::query()->orderBy('number')->get();
        $this->assertSame(['Lea Muster', 'Kim Beispiel'], $runs->map(fn (Run $r): mixed => $r->context['person'])->all());
        $this->assertSame(['NORD', 'NORD'], $runs->pluck('site_code')->all());
        $this->assertSame(2, JournalEntry::query()->where('entry_type', 'start')->count());
        // einzeln gestartet gilt derselbe Schutz vor doppeltem Start
        $this->post('/ablaeufe', ['template' => 'viele', 'context' => $this->entry('Kim Beispiel', 50)['context']])->assertSessionHasErrors('action');
    }

    public function test_one_faulty_entry_stops_all(): void
    {
        $this->begin([$this->entry('Lea Muster', 80), $this->entry('', 50), $this->entry('Kim Beispiel', 'viel')])
            ->assertSessionHasErrors(['entries.1.person', 'entries.2.pensum'])->assertSessionDoesntHaveErrors('entries.0.person');
        $this->begin([$this->entry('Lea Muster', 80), $this->entry('Lea Muster', 50)])->assertSessionHasErrors('entries.1.person');
        $this->assertSame(0, Run::query()->count());
    }

    public function test_known_runs_need_a_confirmation_per_entry(): void
    {
        $this->begin([$this->entry('Lea Muster', 80)])->assertSessionHasNoErrors();
        $entries = [$this->entry('Kim Beispiel', 50), $this->entry('Lea Muster', 80)];
        $this->begin($entries)->assertSessionHasErrors('entries.1.person');
        $this->assertSame(1, Run::query()->count());
        $entries[1]['confirm_duplicate'] = true;
        $this->begin($entries)->assertSessionHasNoErrors();
        $this->assertSame(3, Run::query()->count());
    }

    public function test_size_and_right_are_limited(): void
    {
        $this->begin([])->assertSessionHasErrors('entries');
        $this->begin(array_map(fn (int $i): array => $this->entry("Person {$i}", 50), range(1, 31)))->assertSessionHasErrors('entries');
        $this->signIn('reader');
        $this->begin([$this->entry('Lea Muster', 80), $this->entry('Kim Beispiel', 50)])->assertSessionHasErrors('action');
        $this->assertSame(0, Run::query()->count());
    }

    /** @return array{context: array<string, mixed>, confirm_duplicate: bool} */
    private function entry(string $name, int|string $load): array
    {
        return ['context' => ['person' => $name, 'stichtag' => Dates::add(Today::date(), 30), 'pensum' => $load], 'confirm_duplicate' => false];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return TestResponse<Response>
     */
    private function begin(array $entries, ?string $site = null): TestResponse
    {
        return $this->post('/ablaeufe/sammelstart', ['template' => 'viele', 'site' => $site, 'entries' => $entries]);
    }
}
