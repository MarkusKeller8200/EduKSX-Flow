<?php

namespace App\Models;

/**
 * Laufender oder abgeschlossener Ablauf mit eigener Kopie der Schritte.
 *
 * @property string $number
 * @property string $template_id
 * @property string $template_code
 * @property int $template_version
 * @property string $title
 * @property string $reference_date_label
 * @property string $reference_on
 * @property array<array-key, mixed> $context
 * @property string|null $site_code Schulhaus; leer = ganze Schule
 * @property string $status
 * @property string $started_on
 * @property string|null $completed_on
 * @property string|null $cancelled_on
 * @property string|null $cancel_reason
 * @property string|null $trigger_source
 * @property string|null $planner_date_id
 * @property string|null $parent_run_id
 * @property string|null $parent_step_code
 * @property array<array-key, mixed> $process_owners
 */
class Run extends FlowModel
{
    protected $table = 'runs';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'template_version' => 'integer',
            'context' => 'array',
            'process_owners' => 'array',
        ];
    }
}
