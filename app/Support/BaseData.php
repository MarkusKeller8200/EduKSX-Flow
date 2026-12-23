<?php

namespace App\Support;

use App\Engine\Directory;
use App\Models\CatalogEntry;
use App\Models\EscalationRule;
use App\Models\FlowFunction;
use App\Models\FlowModel;
use App\Models\FlowModule;
use App\Models\LegalSource;
use App\Models\ModuleEvent;
use App\Models\ModuleOperation;
use App\Models\ResponsibilityTask;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Templates\TemplateCatalog;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Grundbestand für eine neue Organisation aus database/data: Funktionen, Kataloge, Funktionendiagramm, Rechtsgrundlagen,
 * Vorgänge der Module, und Ablaufvorlagen. Legt nur an, was fehlt, und ändert nichts Bestehendes.
 */
final class BaseData
{
    /** @return array<string, int> neu angelegte Einträge je Bereich */
    public function install(): array
    {
        $created = DB::transaction(fn (): array => [
            'Funktionen' => $this->rows(FlowFunction::class, self::read('functions'), ['code']),
            'Katalogeinträge' => $this->rows(CatalogEntry::class, self::read('catalogs'), ['catalog', 'code']),
            'Eskalationsstufen' => $this->rows(EscalationRule::class, self::read('escalation'), ['code']),
            'Aufgaben im Funktionendiagramm' => $this->rows(ResponsibilityTask::class, self::read('responsibilities'), ['number']),
            'Rechtsgrundlagen' => $this->rows(LegalSource::class, self::read('sources'), ['code']),
            'Module' => $this->modules(self::read('modules')),
            'Ablaufvorlagen' => $this->templates(self::read('templates')),
        ]);
        app(Directory::class)->flush();
        app(TemplateCatalog::class)->flush();

        return $created;
    }

    /** @return array<array-key, mixed> */
    public static function read(string $name): array
    {
        $data = json_decode((string) file_get_contents(database_path("data/{$name}.json")), true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : throw new RuntimeException("database/data/{$name}.json ist unlesbar.");
    }

    /**
     * @param  class-string<FlowModel>  $model
     * @param  array<array-key, mixed>  $rows
     * @param  list<string>  $keys
     */
    private function rows(string $model, array $rows, array $keys): int
    {
        $created = 0;
        foreach ($rows as $row) {
            $key = array_intersect_key($row, array_flip($keys));
            if (! $model::query()->where($key)->exists()) {
                $model::query()->create($row);
                $created++;
            }
        }

        return $created;
    }

    /** @param  array<array-key, mixed>  $modules */
    private function modules(array $modules): int
    {
        $created = 0;
        foreach ($modules as $data) {
            $module = FlowModule::query()->firstOrCreate(['module_key' => $data['key']], ['name' => $data['name'], 'purpose' => $data['purpose'], 'is_reachable' => true]);
            $created += $module->wasRecentlyCreated ? 1 : 0;
            foreach ($data['operations'] as $o) {
                ModuleOperation::query()->firstOrCreate(['operation_key' => $o['key']], ['module_id' => $module->id, 'title' => $o['title'], 'parameters' => $o['parameters'], 'results' => $o['results'], 'response_type' => $o['response_type'], 'is_active' => true]);
            }
            foreach ($data['events'] as $e) {
                ModuleEvent::query()->firstOrCreate(['event_key' => $e['key']], ['module_id' => $module->id, 'title' => $e['title'], 'event_type' => $e['event_type'], 'payload_fields' => $e['fields'], 'fixed_values' => $e['fixed'], 'is_active' => true]);
            }
        }

        return $created;
    }

    /** @param  array<array-key, mixed>  $templates */
    private function templates(array $templates): int
    {
        $created = 0;
        foreach ($templates as $data) {
            if (Template::query()->where('code', $data['code'])->exists()) {
                continue;
            }
            $released = $data['status'] === 'released';
            $template = Template::query()->create([...$data, 'released_at' => $released ? now() : null, 'origin_base' => $data['origin_version'] !== null ? $data['content'] : null]);
            if ($released) {
                TemplateVersion::query()->create(['template_id' => $template->id, 'version_number' => $template->version_number, 'title' => $template->title, 'released_at' => now(), 'change_reason' => 'Grundbestand', 'content' => $template->content]);
            }
            $created++;
        }

        return $created;
    }
}
