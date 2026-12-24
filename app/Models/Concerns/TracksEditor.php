<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Pflichtspalten «Erstellt von» und «Geändert von» (DB-Standard A3a) aus der angemeldeten Person; leer = System. */
trait TracksEditor
{
    public static function bootTracksEditor(): void
    {
        static::creating(function (Model $model): void {
            $model->setAttribute('created_by_id', $model->getAttribute('created_by_id') ?? Auth::id());
            $model->setAttribute('updated_by_id', $model->getAttribute('updated_by_id') ?? Auth::id());
        });
        static::updating(function (Model $model): void {
            $model->setAttribute('updated_by_id', Auth::id());
        });
    }
}
