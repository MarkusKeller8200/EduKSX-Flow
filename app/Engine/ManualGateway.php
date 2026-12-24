<?php

namespace App\Engine;

use App\Models\ModuleOperation;
use App\Models\Run;
use App\Models\RunStep;

/**
 * Betrieb ohne angebundene Module: Flow merkt den Aufruf vor, die zuständige Person führt ihn im anderen Modul aus und
 * erfasst das Ergebnis. So entsteht nie der Eindruck, ein Konto oder Dossier sei angelegt, obwohl niemand es getan hat.
 */
final class ManualGateway implements OperationGateway
{
    public function call(Run $run, RunStep $step, ModuleOperation $operation): ?array
    {
        return null;
    }

    public function callback(Run $run, RunStep $step, ModuleOperation $operation, array $values): array
    {
        return $values;
    }
}
