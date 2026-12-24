<?php

namespace App\Templates;

use App\Models\Template;
use App\Models\TemplateVersion;
use Illuminate\Support\Collection;

/**
 * Freigegebene Fassungen der Vorlagen. Gestartet wird immer die zuletzt freigegebene Fassung, auch während jemand an
 * einem neuen Entwurf arbeitet; archivierte Vorlagen starten nicht mehr.
 */
final class TemplateCatalog
{
    /** @var Collection<string, ReleasedTemplate>|null */
    private ?Collection $released = null;

    public function flush(): void
    {
        $this->released = null;
    }

    /** @return Collection<string, ReleasedTemplate> */
    public function released(): Collection
    {
        if ($this->released !== null) {
            return $this->released;
        }
        $templates = Template::query()->where('status', '!=', 'archived')->orderBy('template_group')->orderBy('title')->get(['id', 'code', 'title', 'template_group', 'status', 'version_number', 'description', 'process_number'])->keyBy('id');
        $versions = TemplateVersion::query()->whereIn('template_id', $templates->keys())->orderBy('version_number')->get()->keyBy('template_id');   // die höchste gewinnt
        $released = [];
        foreach ($templates as $template) {
            $version = $versions->get($template->id);
            if ($version !== null) {
                $released[$template->code] = new ReleasedTemplate($template->id, $template->code, $version->title, $template->template_group, (string) $template->description, $version->version_number, $version->content);
            }
        }

        return $this->released = collect($released);
    }

    public function find(string $code): ?ReleasedTemplate
    {
        return $this->released()->get($code);
    }

    /** @return list<array{0: ReleasedTemplate, 1: array<string, mixed>}> freigegebene Vorlagen mit Auslöser dieser Art */
    public function withTrigger(string $type): array
    {
        $found = [];
        foreach ($this->released() as $template) {
            foreach ($template->triggers() as $trigger) {
                if (($trigger['type'] ?? null) === $type) {
                    $found[] = [$template, $trigger];
                }
            }
        }

        return $found;
    }
}
