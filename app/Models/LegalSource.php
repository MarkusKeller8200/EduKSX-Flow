<?php

namespace App\Models;

/**
 * Rechtsgrundlage bzw. Quelle, auf die Schritte verweisen.
 *
 * @property string $code
 * @property string $title
 * @property string|null $url
 * @property array<array-key, mixed>|null $codex
 */
class LegalSource extends FlowModel
{
    protected $table = 'sources';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'codex' => 'array',
        ];
    }
}
