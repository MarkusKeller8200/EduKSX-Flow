<?php

namespace App\Models;

/**
 * Vorgang, den ein Modul anbietet.
 *
 * @property string $module_id
 * @property string $operation_key
 * @property string $title
 * @property array<array-key, mixed> $parameters
 * @property array<array-key, mixed> $results
 * @property string $response_type
 * @property bool $is_active
 */
class ModuleOperation extends FlowModel
{
    protected $table = 'module_operations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'results' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
