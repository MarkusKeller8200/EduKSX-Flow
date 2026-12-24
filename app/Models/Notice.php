<?php

namespace App\Models;

/**
 * Mitteilung an eine Funktion.
 *
 * @property string $function_code
 * @property string|null $run_id
 * @property string $day
 * @property string $text
 */
class Notice extends LogModel
{
    protected $table = 'notices';
}
