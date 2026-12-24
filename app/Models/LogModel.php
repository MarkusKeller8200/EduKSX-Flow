<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Basis der Protokolle: fortlaufende Nummer, nur anhängen, nie ändern (DB-Standard A3a, A7).
 *
 * @property int $id
 * @property string $event_id
 * @property string $organization_id
 * @property Carbon $occurred_at
 */
abstract class LogModel extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (LogModel $model): void {
            $model->event_id = (string) Str::uuid7();
            $model->occurred_at = Carbon::now();
        });
    }
}
