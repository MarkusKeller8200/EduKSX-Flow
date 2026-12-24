<?php

namespace App\Models;

/**
 * Protokoll der Auslöser: gestartet, doppelt oder ohne passende Vorlage.
 *
 * @property string $source
 * @property string|null $template_code
 * @property string|null $run_id
 * @property string $outcome
 * @property string $text
 * @property string $day
 */
class TriggerEvent extends LogModel
{
    protected $table = 'trigger_events';
}
