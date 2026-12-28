<?php

namespace Tests\Feature;

use App\Engine\OperationGateway;
use App\Models\Run;
use App\Models\Template;
use App\Support\BaseData;
use App\Support\DemoData;
use App\Support\Today;
use App\Templates\Steering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia;
use LogicException;
use PDO;
use Tests\TestCase;

/** Was das Script und der Container brauchen, und der Vergleich zweier Fassungen. */
final class OperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_of_accounts_is_printed_alone(): void
    {
        $this->artisan('flow:konten')->expectsOutput('0')->assertSuccessful();
        $this->signIn();
        $this->artisan('flow:konten')->expectsOutput('1')->assertSuccessful();
    }

    public function test_version_file_matches_the_footer(): void
    {
        config(['flow.footer.build' => str_repeat('a', 40)]);
        $this->artisan('flow:version-schreiben')->assertSuccessful();
        $file = json_decode(File::get(public_path('version.json')), true);
        File::delete(public_path('version.json'));

        $this->assertSame(trim(File::get(base_path('VERSION'))), $file['version']);
        $this->assertSame(str_repeat('a', 40), $file['build']);
    }

    public function test_backup_is_readable_and_only_ten_are_kept(): void
    {
        $directory = sys_get_temp_dir().'/flow-'.bin2hex(random_bytes(4));
        File::makeDirectory($directory.'/backups', recursive: true);
        $database = new PDO('sqlite:'.$directory.'/flow.sqlite');
        $database->exec('create table runs (title text); insert into runs values (\'Probe\')');
        foreach (range(10, 21) as $minute) {
            File::put("{$directory}/backups/vor-update-20200101T00{$minute}00Z.sqlite", '');
        }
        exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, base_path('docker/sicherung.php'), $directory.'/flow.sqlite', $directory.'/backups'])), $output, $code);
        $files = File::glob($directory.'/backups/*.sqlite');
        $copy = new PDO('sqlite:'.end($files));

        $this->assertSame(0, $code, implode("\n", $output));
        $this->assertCount(10, $files);
        $this->assertSame('Probe', $copy->query('select title from runs')->fetchColumn());
        File::deleteDirectory($directory);
    }

    public function test_backup_can_be_restored(): void
    {
        $directory = sys_get_temp_dir().'/flow-'.bin2hex(random_bytes(4));
        File::makeDirectory($directory);
        $database = $directory.'/flow.sqlite';
        File::put($database, '');
        $env = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => '', 'APP_ENV' => 'testing', 'CACHE_STORE' => 'array'];
        $php = fn (string ...$command) => Process::env($env)->run([PHP_BINARY, ...$command]);
        try {
            foreach ([['migrate', '--force'], ['flow:grundbestand'], ['flow:demo']] as $command) {
                $this->assertTrue($php(base_path('artisan'), ...$command)->successful());
            }
            $runs = fn (string $file): int => (int) (new PDO('sqlite:'.$file))->query('select count(*) from runs')->fetchColumn();
            $before = $runs($database);
            $this->assertGreaterThan(0, $before);
            $this->assertTrue($php(base_path('docker/sicherung.php'), $database, $directory.'/backups', 'taeglich')->successful());
            $backup = File::glob($directory.'/backups/taeglich-*.sqlite')[0];
            (new PDO('sqlite:'.$database))->exec('delete from runs');
            $this->assertSame(0, $runs($database));

            File::put($directory.'/kaputt.sqlite', 'keine Datenbank');
            $this->assertFalse($php(base_path('docker/wiederherstellen.php'), $directory.'/kaputt.sqlite', $database)->successful());
            $this->assertSame(0, $runs($database), 'Eine beschädigte Sicherung ändert nichts.');

            $started = microtime(true);
            $result = $php(base_path('docker/wiederherstellen.php'), $backup, $database);
            $this->assertTrue($result->successful(), $result->errorOutput());
            $this->assertSame($before, $runs($database));
            $this->assertSame(0, $runs(File::glob($database.'.vorher-*')[0]), 'Der ersetzte Stand bleibt daneben liegen.');
            $this->assertTrue($php(base_path('artisan'), 'flow:motor')->successful());
            $this->assertLessThan(60, microtime(true) - $started);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_monitoring_and_public_pages_name_no_person(): void
    {
        app(BaseData::class)->install();
        app(DemoData::class)->install();
        foreach (['/up', '/health', '/metrics', '/version.json', '/.well-known/eduksx-module.json', '/versionen', '/robots.txt', '/sitemap.xml'] as $path) {
            $content = (string) $this->get($path)->getContent();
            foreach (Run::query()->get() as $run) {
                $this->assertStringNotContainsString((string) $run->context['person'], $content, $path);
            }
        }
    }

    public function test_production_has_neither_demo_data_nor_simulation(): void
    {
        config(['flow.simulation' => true]);
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->assertThrows(fn () => app(OperationGateway::class), LogicException::class);
            config(['flow.gateway' => 'manual']);
            $this->artisan('flow:demo')->assertFailed();
            $this->assertSame(0, Run::query()->withoutGlobalScopes()->count());
            $this->assertFalse(Today::simulationEnabled());
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_draft_is_compared_with_the_released_version(): void
    {
        app(BaseData::class)->install();
        $this->signIn();
        $template = Template::query()->where('code', 'onboarding')->sole();
        $content = $template->content;
        $content['steps'][0]['title'] = 'Eintritt melden';
        app(Steering::class)->saveContent($template, $content);

        $this->get('/vorlagen/onboarding')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('comparison.to', 'aktuell')
            ->where('comparison.from', (string) ($template->refresh()->version_number - 1))
            ->has('comparison.diff'));
    }

    public function test_only_settings_of_flow_can_be_changed(): void
    {
        $this->signIn();
        $this->get('/admin/einstellungen')->assertInertia(fn (AssertableInertia $page) => $page->has('groups.0.settings.0.key'));
        $this->put('/admin/einstellungen', ['values' => ['retention.completed_runs_days' => 5]])->assertSessionHasErrors();
        $this->put('/admin/einstellungen', ['values' => ['retention.completed_runs_days' => 400]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'retention.completed_runs_days']);
    }
}
