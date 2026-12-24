<?php

namespace App\Engine;

use App\Models\ModuleOperation;
use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Support\Str;
use LogicException;

/** Erfundene Ergebnisse für Tests und Vorführung; in Produktion gesperrt. */
final class SimulatedGateway implements OperationGateway
{
    public function __construct()
    {
        if (app()->isProduction()) {
            throw new LogicException('FLOW_GATEWAY=simulated ist in Produktion nicht erlaubt.');
        }
    }

    public function call(Run $run, RunStep $step, ModuleOperation $operation): ?array
    {
        return $operation->response_type === 'immediate' ? $this->results($run, $step, $operation) : null;
    }

    public function callback(Run $run, RunStep $step, ModuleOperation $operation, array $values): array
    {
        return [...$this->results($run, $step, $operation), ...array_filter($values, fn (string $v): bool => trim($v) !== '')];
    }

    /** @return array<string, string> */
    private function results(Run $run, RunStep $step, ModuleOperation $operation): array
    {
        $year = substr($run->reference_on, 0, 4);
        $number = str_pad((string) (abs(crc32($run->number.$step->code)) % 9000 + 1000), 4, '0');
        $prefixes = ['file_number' => "PD-{$year}-", 'decree_number' => "AV-{$year}-", 'assignment_number' => "BA-{$year}-", 'order_number' => 'B-', 'handover_number' => 'UP-', 'matter_number' => "G-{$year}-", 'resolution_number' => "BES-{$year}-", 'learner_number' => 'S-', 'inventory_number' => 'INV-', 'document_number' => 'DOK-'];
        $results = [];
        foreach ($operation->results as $field) {
            $field = Expression::text($field);
            $results[$field] = match (true) {
                isset($prefixes[$field]) => $prefixes[$field].$number,
                $field === 'username' => Str::slug(Expression::text($run->context['person'] ?? 'konto'), '.').'@schule.example',
                $field === 'date' => Expression::text($step->parameters['date'] ?? Dates::add($run->reference_on, $step->offset_days)),
                $field === 'received' => 'bestätigt '.Dates::display(Today::date()),
                $field === 'votes' => 'einstimmig angenommen',
                $field === 'credit' => 'Budgetkredit vorhanden',
                $field === 'findings' => 'keine Abweichungen',
                default => 'ja',
            };
        }

        return $results;
    }
}
