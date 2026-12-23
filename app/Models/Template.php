<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * Ablaufvorlage: bearbeitbarer Stand; freigegebene Fassungen stehen in template_versions.
 *
 * @property string $code
 * @property int $version_number
 * @property string $title
 * @property string $template_group
 * @property string $status
 * @property string|null $description
 * @property string|null $process_number
 * @property string $process_category
 * @property string $protection_need
 * @property int|null $review_interval_months
 * @property string|null $last_review_on
 * @property string|null $review_due_reason
 * @property string|null $valid_from
 * @property string|null $valid_until
 * @property string|null $process_documents
 * @property Carbon|null $released_at
 * @property string|null $released_by_id
 * @property string $origin
 * @property int|null $origin_version
 * @property array<array-key, mixed>|null $origin_base
 * @property array<array-key, mixed> $content
 */
class Template extends FlowModel
{
    protected $table = 'templates';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'released_at' => 'datetime',
            'origin_version' => 'integer',
            'origin_base' => 'array',
            'content' => 'array',
        ];
    }
}
