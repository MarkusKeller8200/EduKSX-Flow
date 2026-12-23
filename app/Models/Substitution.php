<?php

namespace App\Models;

/**
 * Stellvertretung einer Funktion für einen Zeitraum.
 *
 * @property string $function_code
 * @property string $substitute_code
 * @property string $valid_from
 * @property string $valid_until
 * @property string|null $reason
 */
class Substitution extends FlowModel
{
    protected $table = 'substitutions';
}
