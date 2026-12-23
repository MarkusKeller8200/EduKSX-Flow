<?php

namespace App\Models;

/**
 * Ereignis, das ein Modul meldet und das Abläufe starten kann.
 *
 * @property string $module_id
 * @property string $event_key
 * @property string $title
 * @property string $event_type
 * @property array<array-key, mixed> $payload_fields
 * @property array<array-key, mixed> $fixed_values
 * @property bool $is_active
 */
class ModuleEvent extends FlowModel
{
    protected $table = 'module_events';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload_fields' => 'array',
            'fixed_values' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
