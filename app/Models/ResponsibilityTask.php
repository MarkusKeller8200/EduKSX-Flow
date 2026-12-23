<?php

namespace App\Models;

/**
 * Aufgabe im Funktionendiagramm mit den Kompetenzen je Funktion.
 *
 * @property string $number
 * @property string $title
 * @property string|null $task_area
 * @property array<array-key, mixed> $assignments
 */
class ResponsibilityTask extends FlowModel
{
    protected $table = 'responsibility_tasks';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'assignments' => 'array',
        ];
    }
}
