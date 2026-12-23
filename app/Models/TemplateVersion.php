<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * Freigegebene, unveränderliche Fassung einer Vorlage.
 *
 * @property string $template_id
 * @property int $version_number
 * @property string $title
 * @property Carbon $released_at
 * @property string|null $released_by_id
 * @property string $change_reason
 * @property array<array-key, mixed> $content
 */
class TemplateVersion extends FlowModel
{
    protected $table = 'template_versions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'released_at' => 'datetime',
            'content' => 'array',
        ];
    }
}
