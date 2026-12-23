<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Schlüssel gegen doppelten Start eines Ablaufs.
 *
 * @property int $id
 * @property string $trigger_key
 * @property string $run_id
 */
class TriggerKey extends Model
{
    use BelongsToOrganization;

    protected $table = 'trigger_keys';

    public $timestamps = false;

    protected $guarded = [];
}
