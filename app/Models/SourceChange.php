<?php

namespace App\Models;

/**
 * Gemeldete Änderung einer Rechtsgrundlage.
 *
 * @property string $source_code
 * @property string $change_type
 * @property string|null $valid_from
 * @property string|null $remark
 * @property string $reported_on
 * @property string|null $codex_event_id
 */
class SourceChange extends FlowModel
{
    protected $table = 'source_changes';
}
