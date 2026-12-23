<?php

namespace App\Models;

/**
 * Eintrag eines Katalogs der Einstellungen (Kompetenzen, Aufgabenbereiche).
 *
 * @property string $catalog
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string|null $tooltip
 * @property string|null $color
 * @property array<array-key, mixed> $data
 * @property bool $is_active
 * @property int $position
 */
class CatalogEntry extends FlowModel
{
    protected $table = 'catalog_entries';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
