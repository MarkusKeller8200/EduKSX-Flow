<?php

namespace App\Models;

/**
 * Eskalationsstufe je Fristart.
 *
 * @property string $code
 * @property string $deadline_type
 * @property int $level
 * @property int $offset_days
 * @property string $recipient
 * @property string|null $recipient_function
 * @property string $text
 * @property string|null $tooltip
 * @property string|null $color
 * @property bool $is_active
 */
class EscalationRule extends FlowModel
{
    protected $table = 'escalation_rules';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'offset_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
