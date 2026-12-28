<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\Template;
use App\Support\BaseData;
use App\Support\DemoData;
use EduKSX\Core\Service\ServiceAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/** Antworten der laufenden API gegen openapi/flow-v1.json (KONZEPT-FLOW 8: G-10). */
final class OpenApiTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> */
    private array $spec;

    protected function setUp(): void
    {
        parent::setUp();
        $this->spec = json_decode(File::get(base_path('openapi/flow-v1.json')), true);
        app(BaseData::class)->install();
        app(DemoData::class)->install();
    }

    public function test_reading_answers_match_the_description(): void
    {
        $this->signIn();
        $checked = 0;
        foreach (['/api/v1/me/tasks', '/api/v1/org/overview', '/api/v1/runs', '/api/v1/templates', '/api/v1/trigger-events', '/api/v1/modules'] as $path) {
            $this->check('get', $path, $this->getJson($path));
        }
        foreach (Run::query()->pluck('id') as $id) {
            $this->check('get', '/api/v1/runs/{run}', $this->getJson("/api/v1/runs/{$id}"));
            $checked++;
        }
        foreach (Template::query()->pluck('code') as $code) {
            $this->check('get', '/api/v1/templates/{code}', $this->getJson("/api/v1/templates/{$code}"));
            $this->check('get', '/api/v1/templates/{code}/diagram', $this->getJson("/api/v1/templates/{$code}/diagram"));
        }
        $this->assertGreaterThan(2, $checked);
    }

    public function test_writing_answers_match_the_description(): void
    {
        $this->signIn();
        $input = ['template' => 'onboarding', 'context' => ['person' => 'Lea Beispiel', 'stichtag' => now()->addDays(60)->toDateString(), 'funktion' => 'Klassenlehrperson', 'pensum' => 80]];
        $this->check('post', '/api/v1/runs/preview', $this->postJson('/api/v1/runs/preview', $input));
        $created = $this->postJson('/api/v1/runs', $input);
        $this->check('post', '/api/v1/runs', $created, 201);
        $this->check('post', '/api/v1/runs', $this->postJson('/api/v1/runs', $input), 409);
        $this->check('post', '/api/v1/runs', $this->postJson('/api/v1/runs', ['template' => 'onboarding', 'context' => []]), 422);
        $this->check('post', '/api/v1/runs', $this->postJson('/api/v1/runs', ['template' => 'gibt-es-nicht']), 404);

        $run = '/api/v1/runs/'.$created->json('data.id');
        $etag = fn (): array => ['If-Match' => (string) $this->getJson($run)->headers->get('ETag')];
        $this->check('post', '/api/v1/runs/{run}/pause', $this->postJson("{$run}/pause", ['reason' => 'Test']), 428);
        $this->check('post', '/api/v1/runs/{run}/pause', $this->postJson("{$run}/pause", ['reason' => 'Test'], ['If-Match' => '"veraltet"']), 412);
        $this->check('post', '/api/v1/runs/{run}/pause', $this->postJson("{$run}/pause", ['reason' => 'Test'], $etag()));
        $this->check('post', '/api/v1/runs/{run}/resume', $this->postJson("{$run}/resume", ['reason' => 'Test'], $etag()));
        $this->check('post', '/api/v1/runs/{run}/context', $this->postJson("{$run}/context", ['reason' => 'Test', 'context' => ['person' => 'Kim Beispiel']], $etag()));
        $this->check('post', '/api/v1/runs/{run}/reference-date', $this->postJson("{$run}/reference-date", ['reason' => 'Test', 'reference_on' => now()->addDays(70)->toDateString()], $etag()));
        $this->check('post', '/api/v1/runs/{run}/steps', $this->postJson("{$run}/steps", ['reason' => 'Test', 'title' => 'Zusatz', 'type' => 'task', 'role' => 'SV', 'due_on' => now()->addDays(5)->toDateString()], $etag()));
        $step = collect($this->getJson($run)->json('data.steps'))->firstWhere('status', 'ready');
        $this->check('post', '/api/v1/runs/{run}/steps/{step}/skip', $this->postJson("{$run}/steps/{$step['code']}/skip", ['reason' => 'Test']));
        $this->check('post', '/api/v1/runs/{run}/steps/{step}/reopen', $this->postJson("{$run}/steps/{$step['code']}/reopen", ['reason' => 'Test']));
        $this->check('post', '/api/v1/runs/{run}/steps/{step}/role', $this->postJson("{$run}/steps/{$step['code']}/role", ['reason' => 'Test', 'role' => 'gibt es nicht']), 422);
        $this->check('post', '/api/v1/runs/{run}/cancel', $this->postJson("{$run}/cancel", ['reason' => 'Test'], $etag()));
        $this->check('post', '/api/v1/templates/{code}/copy', $this->postJson('/api/v1/templates/onboarding/copy', ['title' => 'Kopie zum Testen']), 201);
    }

    public function test_module_answers_match_the_description(): void
    {
        $this->check('get', '/api/v1/runs', $this->getJson('/api/v1/runs'), 401);
        $admin = $this->signIn();
        $accounts = app(ServiceAccounts::class);
        $account = $accounts->create($admin, 'Testmodul', 'Test', ['flow:modules.write', 'flow:deadlines.read'], $admin->organization_id);
        $token = ['Authorization' => 'Bearer '.$accounts->createToken($admin, $account, 'Test', 30)['plain']];
        auth()->guard('web')->logout();
        $this->check('get', '/api/v1/deadlines', $this->getJson('/api/v1/deadlines', $token));
        $this->check('get', '/api/v1/deadlines', $this->getJson('/api/v1/deadlines?from=morgen', $token), 422);
        $this->check('post', '/api/v1/operation-calls/callback', $this->postJson('/api/v1/operation-calls/callback', [], $token), 403);
        $this->check('post', '/api/v1/modules/{key}/registration', $this->postJson('/api/v1/modules/archive/registration', ['name' => 'Archiv', 'operations' => [['key' => 'archive.file.open', 'title' => 'Akte eröffnen', 'parameters' => ['person'], 'results' => [], 'response_type' => 'callback']], 'events' => []], $token));
    }

    /** @param  TestResponse<Response>  $response */
    private function check(string $method, string $path, TestResponse $response, int $status = 200): void
    {
        $place = strtoupper($method)." {$path} {$status}";
        $this->assertSame($status, $response->getStatusCode(), $place.': '.substr((string) $response->getContent(), 0, 300));
        $described = $this->resolve($this->spec['paths'][$path][$method]['responses'][(string) $status] ?? []);
        $this->assertNotSame([], $described, "{$place} ist nicht beschrieben");
        $type = (string) array_key_first($described['content']);
        $this->assertStringStartsWith($type, (string) $response->headers->get('Content-Type'), $place);
        foreach (array_keys($described['headers'] ?? []) as $header) {
            $this->assertNotNull($response->headers->get((string) $header), "{$place}: Kopfzeile {$header} fehlt");
        }
        $this->assertSame([], $this->problems($described['content'][$type]['schema'], json_decode((string) $response->getContent()), '$'), $place);
    }

    /**
     * Die in der Beschreibung verwendeten Regeln von JSON Schema: type, enum, required, properties, items, allOf, format.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private function problems(array $schema, mixed $value, string $at): array
    {
        $schema = $this->resolve($schema);
        $problems = [];
        foreach ($schema['allOf'] ?? [] as $part) {
            array_push($problems, ...$this->problems($part, $value, $at));
        }
        $type = match (true) {
            $value === null => 'null', is_bool($value) => 'boolean', is_int($value) => 'integer', is_float($value) => 'number', is_string($value) => 'string', is_array($value) => 'array', default => 'object'
        };
        $types = (array) ($schema['type'] ?? $type);
        if (! in_array($type, $types, true) && ! ($type === 'integer' && in_array('number', $types, true))) {
            return [...$problems, "{$at}: {$type} statt ".implode('/', $types)];
        }
        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            $problems[] = "{$at}: Wert ".json_encode($value).' ist nicht vorgesehen';
        }
        $pattern = ['date' => '/^\d{4}-\d{2}-\d{2}$/', 'uuid' => '/^[0-9a-f-]{36}$/', 'date-time' => '/^\d{4}-\d{2}-\d{2}T/'][$schema['format'] ?? ''] ?? null;
        if ($pattern !== null && is_string($value) && preg_match($pattern, $value) !== 1) {
            $problems[] = "{$at}: kein {$schema['format']}";
        }
        if (is_array($value) && isset($schema['items'])) {
            foreach ($value as $index => $item) {
                array_push($problems, ...$this->problems($schema['items'], $item, "{$at}[{$index}]"));
            }
        }
        if (is_object($value)) {
            foreach ($schema['required'] ?? [] as $name) {
                if (! property_exists($value, $name)) {
                    $problems[] = "{$at}.{$name} fehlt";
                }
            }
            foreach ($schema['properties'] ?? [] as $name => $property) {
                if (property_exists($value, $name)) {
                    array_push($problems, ...$this->problems($property, $value->{$name}, "{$at}.{$name}"));
                }
            }
        }

        return array_slice($problems, 0, 10);
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function resolve(array $node): array
    {
        while (isset($node['$ref'])) {
            $node = array_reduce(explode('/', substr($node['$ref'], 2)), fn (array $at, string $key): array => $at[$key], $this->spec);
        }

        return $node;
    }
}
