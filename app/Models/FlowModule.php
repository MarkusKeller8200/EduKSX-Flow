<?php

namespace App\Models;

/**
 * Anderes EduKSX-Modul mit seinen Vorgängen und Ereignissen.
 *
 * @property string $module_key
 * @property string $name
 * @property string|null $purpose
 * @property bool $is_reachable
 */
class FlowModule extends FlowModel
{
    protected $table = 'modules';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_reachable' => 'boolean',
        ];
    }
}
