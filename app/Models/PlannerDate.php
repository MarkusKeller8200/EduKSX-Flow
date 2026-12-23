<?php

namespace App\Models;

/**
 * Termin aus EduKSX-Planner (KONZEPT-FLOW E25). Flow führt keine Termine; die Zeile ist eine Kopie der letzten Meldung.
 *
 * @property string $external_id
 * @property string $series_key
 * @property string $title
 * @property string $occurs_on
 * @property bool $is_cancelled
 */
class PlannerDate extends FlowModel
{
    protected $table = 'planner_dates';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_cancelled' => 'boolean'];
    }
}
