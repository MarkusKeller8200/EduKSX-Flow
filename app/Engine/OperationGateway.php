<?php

namespace App\Engine;

use App\Models\ModuleOperation;
use App\Models\Run;
use App\Models\RunStep;

/** Weg zu den Vorgängen der anderen Module. */
interface OperationGateway
{
    /**
     * Liefert das Modul das Ergebnis sofort (Felder nach dem Vorgang) oder folgt eine Rückmeldung (null)?
     *
     * @return array<string, string>|null
     */
    public function call(Run $run, RunStep $step, ModuleOperation $operation): ?array;

    /**
     * Ergebnis einer Rückmeldung aus den erfassten Werten.
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    public function callback(Run $run, RunStep $step, ModuleOperation $operation, array $values): array;
}
