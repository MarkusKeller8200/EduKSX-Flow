import type { ValueColor } from '@eduksx/ui';

export type Deadline = 'overdue' | 'at_risk' | 'today' | 'soon' | null;
export type RunStatus = 'running' | 'paused' | 'completed' | 'cancelled';
export type StepStatus =
    | 'waiting'
    | 'scheduled'
    | 'ready'
    | 'running'
    | 'failed'
    | 'done'
    | 'skipped'
    | 'cancelled';
export type StepType =
    | 'task'
    | 'call'
    | 'approval'
    | 'decision'
    | 'evidence'
    | 'form'
    | 'appointment'
    | 'wait'
    | 'notification'
    | 'subprocess';
export type DeadlineType = 'statutory' | 'internal' | 'recommendation';

export type FlowFunction = {
    code: string;
    name: string;
    group: string;
    external: boolean;
    color: ValueColor | null;
};

/** Schulhäuser, die das Konto einem Ablauf geben kann */
export type SiteChoice = {
    options: { code: string; name: string }[];
    required: boolean;
    default: string;
};

export type RunSummary = {
    id: string;
    number: string;
    title: string;
    version: number;
    template: string;
    subject: string;
    status: RunStatus;
    site: string | null;
    /** null, solange die Organisation keine Schulhäuser führt */
    site_name: string | null;
    reference_label: string;
    reference_on: string;
    started_on: string;
    ended_on: string | null;
    trigger: string | null;
    parent_run_id: string | null;
    steps_done: number;
    steps_total: number;
    overdue: number;
    next: {
        title: string;
        status: StepStatus;
        role: string;
        due_on: string;
        deadline: Deadline;
    } | null;
};

export type Step = {
    id: string;
    code: string;
    position: number;
    title: string;
    type: StepType;
    type_label: string;
    status: StepStatus;
    role: string;
    role_name: string;
    delegated_to: string | null;
    substitutes: string[];
    offset_days: number;
    due_on: string;
    deadline_type: DeadlineType;
    deadline: Deadline;
    escalation: number;
    predecessors: string[];
    informed: string[];
    source: string;
    condition: string | null;
    condition_lifted: boolean;
    operation: {
        key: string;
        title: string;
        module: string;
        results: string[];
    } | null;
    automatic: boolean;
    parameters: Record<string, string> | null;
    options: string[];
    form_fields: TemplateField[];
    result: Record<string, string> | null;
    error: string | null;
    remark: string | null;
    done_on: string | null;
    done_by: string | null;
    child_run_id: string | null;
    is_added: boolean;
    responsibility: {
        number: string;
        title: string | null;
        features: string[];
    } | null;
    authority_change: unknown;
    four_eyes: unknown;
    needs_four_eyes: boolean;
    approval: {
        roles: string[];
        needed: number;
        votes: Record<string, string>;
    } | null;
    acts_for: string | null;
    acts_for_name: string | null;
    is_substitute: boolean;
    can: {
        complete: boolean;
        advance: boolean;
        confirm: boolean;
        retry: boolean;
        delegate: boolean;
        delegate_blocked: boolean;
        revoke_delegation: boolean;
        intervene: boolean;
        reopen: boolean;
    };
};

export type Task = Step & {
    run: {
        id: string;
        number: string;
        title: string;
        subject: string;
        site_name: string | null;
    };
};

export type TemplateField = {
    key: string;
    label: string;
    type: 'text' | 'number' | 'date' | 'choice';
    options: string[];
    required: boolean;
};

export type TemplateStep = {
    code: string;
    title: string;
    role: string;
    offset_days: number;
    predecessors: string[];
    type: StepType;
    deadline_type: DeadlineType;
    operation: string | null;
    parameters: Record<string, string>;
    automatic: boolean;
    informed: string[];
    condition: { field: string; op: string; value: string } | null;
    responsibility_number: string | null;
    source: string;
    checked_version: string | null;
    options: string[];
    /** fehlt in Fassungen von vor der Schrittart «Formular» */
    form_fields?: TemplateField[];
    sub_template: string | null;
    sub_offset_days: number;
    approval_roles: string[];
    approval_quorum: string | null;
};

export type Trigger = {
    type: 'module_event' | 'planner_date' | 'run_completed';
    module_event?: string;
    series_key?: string;
    /** Name des Termins, falls EduKSX-Planner ihn noch nicht geliefert hat */
    label?: string;
    template?: string;
    offset_days: number;
};

export type TemplateContent = {
    reference_date_label: string;
    process_owners: string[];
    fields: TemplateField[];
    steps: TemplateStep[];
    triggers: Trigger[];
};

/** Kennzahlen einer Vorlage, erst ab der Mindestzahl abgeschlossener Abläufe. */
export type TemplateFigures = {
    completed: number;
    cancelled: number;
    median_days: number;
    on_time_percent: number;
};

export type TemplateSummary = {
    code: string;
    title: string;
    group: string;
    version: number;
    status: 'draft' | 'released' | 'archived';
    description: string | null;
    steps: number;
    active_runs: number;
    errors: number;
    warnings: number;
    triggers: string[];
    process_number: string | null;
    process_category: string;
    protection_need: string;
    review: {
        state: 'due' | 'soon' | 'current' | 'none';
        next: string | null;
        last: string | null;
        interval: number | null;
        reason: string | null;
    };
};
