<?php

namespace App\Models;

/**
 * Protokollierter Aufruf eines Vorgangs in einem anderen Modul.
 *
 * @property string $run_id
 * @property string $step_code
 * @property string $title
 * @property string $operation_key
 * @property array<array-key, mixed> $parameters
 * @property string $status
 * @property array<array-key, mixed>|null $response
 * @property string $day
 */
class OperationCall extends LogModel
{
    protected $table = 'operation_calls';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'parameters' => 'array',
            'response' => 'array',
        ];
    }
}
