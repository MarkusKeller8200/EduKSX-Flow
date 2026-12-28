<?php

namespace Tests\Feature;

use App\Models\LogModel;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Substitution;
use App\Models\User;
use App\Support\BaseData;
use App\Support\DemoData;
use App\Support\Organization;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

/** Mandantentrennung mit zwei Organisationen (G-06) und Änderungsprotokoll über alle Modelle (G-08). */
final class OrganizationScopeTest extends TestCase
{
    use RefreshDatabase;

    private const OTHER = '01937a00-0000-7000-8000-0000000000ff';

    /** Stellen, die ausdrücklich über alle Organisationen lesen, mit Begründung; neue Stellen gehören hierher. */
    private const ACROSS = [];

    /** Modelle ohne Historie: Hilfstabellen ohne fachliche Angaben */
    private const WITHOUT_HISTORY = ['OutgoingEvent', 'TriggerKey'];

    public function test_every_model_only_sees_its_organisation(): void
    {
        app(BaseData::class)->install();
        app(DemoData::class)->install();
        User::factory()->create();
        $own = $this->counts();
        $this->assertGreaterThan(15, count(array_filter($own)));
        Organization::run(self::OTHER, function (): void {
            $this->assertSame([], array_filter($this->counts()), 'Die zweite Organisation beginnt leer.');
            app(BaseData::class)->install();
            app(DemoData::class)->install();
            User::factory()->create();
        });
        $this->assertSame($own, $this->counts());
        foreach ($this->models() as $class) {
            if (($own[$class] ?? 0) > 0) {
                $this->assertGreaterThan($own[$class], $class::query()->toBase()->from((new $class)->getTable())->getConnection()->table((new $class)->getTable())->count(), $class);
            }
        }
    }

    public function test_foreign_records_answer_like_missing_ones(): void
    {
        $foreign = Organization::run(self::OTHER, function (): array {
            app(BaseData::class)->install();
            app(DemoData::class)->install();
            $run = Run::query()->where('status', 'running')->firstOrFail();

            return ['run' => $run->id, 'step' => (string) RunStep::query()->where('run_id', $run->id)->value('code'), 'user' => User::factory()->create()->id, 'call' => (string) OperationCall::query()->value('event_id'), 'substitution' => (string) Substitution::query()->value('id')];
        });
        app(BaseData::class)->install();
        $this->signIn();
        $before = $this->fingerprint();
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $names = $route->parameterNames();
            if ($names === [] || array_diff($names, [...array_keys($foreign), 'action']) !== [] || ! in_array('auth', $route->gatherMiddleware(), true) || array_intersect($names, ['action']) === $names) {
                continue;
            }
            foreach (isset($route->wheres['action']) ? explode('|', $route->wheres['action']) : [''] as $action) {
                $uri = '/'.strtr($route->uri(), ['{action}' => $action, ...array_combine(array_map(fn (string $n): string => "{{$n}}", array_keys($foreign)), $foreign)]);
                $this->assertSame(404, $this->json($route->methods()[0], $uri, ['reason' => 'Test', 'name' => 'Test', 'role' => 'admin', 'functions' => []], ['If-Match' => '"1"'])->getStatusCode(), $route->methods()[0].' '.$uri);
            }
        }
        $this->assertSame($before, $this->fingerprint(), 'In der fremden Organisation hat sich nichts geändert.');
    }

    public function test_the_filter_is_never_removed_silently(): void
    {
        foreach (File::allFiles(app_path()) as $file) {
            $path = $file->getRelativePathname();
            if ($path === 'Models/Concerns/BelongsToOrganization.php') {
                continue;
            }
            $this->assertStringNotContainsString('withoutGlobalScope', $file->getContents(), $path);
            if (str_contains($file->getContents(), 'acrossOrganizations(')) {
                $this->assertArrayHasKey($path, self::ACROSS, "{$path} liest über alle Organisationen: hier begründen.");
            }
        }
    }

    public function test_changes_are_recorded_for_every_subject_table(): void
    {
        foreach ($this->models() as $class) {
            $name = class_basename($class);
            $this->assertSame(! is_subclass_of($class, LogModel::class) && ! in_array($name, self::WITHOUT_HISTORY, true), in_array(RecordsDataChanges::class, class_uses_recursive($class), true), $name);
        }
        app(BaseData::class)->install();
        app(DemoData::class)->install();
        $user = $this->signIn();
        $run = Run::query()->where('status', 'running')->firstOrFail();
        $run->update(['status' => 'paused', 'reference_on' => '2031-02-03']);
        $entry = (array) DB::table(DataChanges::table())->where('subject_type', 'runs')->where('subject_id', $run->id)->orderByDesc('id')->first();
        $changes = json_decode((string) $entry['changes'], true);
        $this->assertStringContainsString('running', (string) json_encode($changes['status']));
        $this->assertStringContainsString('paused', (string) json_encode($changes['status']));
        $this->assertSame('changed', $changes['reference_on'], 'Bei vertraulichen Angaben steht nur, dass sie geändert haben.');
        $this->assertSame($user->id, $entry['actor_id']);
    }

    /** @return array<class-string<Model>, int> */
    private function counts(): array
    {
        $counts = [];
        foreach ($this->models() as $class) {
            $counts[$class] = $class::query()->count();
        }

        return $counts;
    }

    private function fingerprint(): string
    {
        return Organization::run(self::OTHER, fn (): string => hash('sha256', (string) json_encode([Run::query()->get(), RunStep::query()->get(), User::query()->get(), Substitution::query()->get(), OperationCall::query()->get()])));
    }

    /** @return list<class-string<Model>> */
    private function models(): array
    {
        $models = [];
        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.$file->getBasename('.php');
            if (is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $models[] = $class;
            }
        }

        return $models;
    }
}
