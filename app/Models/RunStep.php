<?php

namespace App\Models;

/**
 * Schritt eines Ablaufs.
 *
 * @property string $run_id
 * @property string $code
 * @property int $position
 * @property string $title
 * @property string $role_code
 * @property int $offset_days
 * @property array<array-key, mixed> $predecessors
 * @property array<array-key, mixed> $informed
 * @property string $step_type
 * @property string $deadline_type
 * @property array<array-key, mixed> $options
 * @property list<array<string, mixed>>|null $form_fields
 * @property string|null $operation_key
 * @property array<array-key, mixed> $parameter_template
 * @property array<array-key, mixed>|null $parameters
 * @property bool $is_automatic
 * @property array<array-key, mixed>|null $condition
 * @property string|null $responsibility_number
 * @property string $source_text
 * @property string|null $sub_template_code
 * @property int $sub_offset_days
 * @property array<array-key, mixed> $approval_roles
 * @property string|null $approval_quorum
 * @property string $status
 * @property array<array-key, mixed>|null $result
 * @property string|null $error
 * @property string|null $remark
 * @property string|null $done_on
 * @property string|null $done_by
 * @property string|null $delegated_to
 * @property string|null $child_run_id
 * @property array<array-key, mixed> $escalation_levels
 * @property bool $is_branch_skipped
 * @property bool $is_added
 * @property bool $is_forced
 * @property bool $is_manual_only
 * @property bool $competence_checked
 * @property array<array-key, mixed>|null $authority_change
 * @property array<array-key, mixed>|null $approval_votes
 * @property array<array-key, mixed>|null $four_eyes
 */
class RunStep extends FlowModel
{
    protected $table = 'run_steps';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'offset_days' => 'integer',
            'predecessors' => 'array',
            'informed' => 'array',
            'options' => 'array',
            'form_fields' => 'array',
            'parameter_template' => 'array',
            'parameters' => 'array',
            'is_automatic' => 'boolean',
            'condition' => 'array',
            'sub_offset_days' => 'integer',
            'approval_roles' => 'array',
            'result' => 'array',
            'escalation_levels' => 'array',
            'is_branch_skipped' => 'boolean',
            'is_added' => 'boolean',
            'is_forced' => 'boolean',
            'is_manual_only' => 'boolean',
            'competence_checked' => 'boolean',
            'authority_change' => 'array',
            'approval_votes' => 'array',
            'four_eyes' => 'array',
        ];
    }
}
