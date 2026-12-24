<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksEditor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Basis der Fachdaten: UUID, Mandant, Bearbeitungsstand und Historie (DB-Standard A3a, A6, A7).
 *
 * @property string $id
 * @property string $organization_id
 * @property int $lock_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class FlowModel extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksEditor;

    protected $guarded = [];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];
}
