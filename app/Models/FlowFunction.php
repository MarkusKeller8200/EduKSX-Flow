<?php

namespace App\Models;

/**
 * Funktion (Rolle) der Schule: zuständig in Abläufen und im Funktionendiagramm.
 *
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string|null $tooltip
 * @property string|null $color
 * @property string $function_group
 * @property string|null $superior_code
 * @property bool $is_external
 * @property bool $is_active
 * @property int $position
 */
class FlowFunction extends FlowModel
{
    protected $table = 'functions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_external' => 'boolean',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
