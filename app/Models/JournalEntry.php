<?php

namespace App\Models;

/**
 * Eintrag im Journal eines Ablaufs.
 *
 * @property string $run_id
 * @property string $day
 * @property string $actor_label
 * @property string $entry_type
 * @property string $text
 * @property string|null $reason
 */
class JournalEntry extends LogModel
{
    protected $table = 'run_journal_entries';
}
