<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Fachtabellen von EduKSX-Flow nach docs/DATENMODELL.md. Vorlagen halten Startfelder, Schritte und Auslöser als ein Dokument
| (content): Entwurf und freigegebene Fassung haben so dieselbe Form und werden immer als Ganzes gespeichert.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('functions', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('code');
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('tooltip')->nullable();
            $t->string('color')->nullable();
            $t->string('function_group');
            $t->string('superior_code')->nullable();
            $t->boolean('is_external');
            $t->boolean('is_active');
            $t->integer('position');
            $this->standard($t);
            $t->unique(['organization_id', 'code']);
        });
        StrictSchema::harden('functions');

        Schema::create('catalog_entries', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('catalog');
            $t->string('code');
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('tooltip')->nullable();
            $t->string('color')->nullable();
            $t->json('data');
            $t->boolean('is_active');
            $t->integer('position');
            $this->standard($t);
            $t->unique(['organization_id', 'catalog', 'code']);
        });
        StrictSchema::harden('catalog_entries', [
            'catalog_entries_catalog_check' => '"catalog" in (\'competence\', \'task_area\')',
        ]);

        Schema::create('escalation_rules', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('code');
            $t->string('deadline_type');
            $t->integer('level');
            $t->integer('offset_days');
            $t->string('recipient');
            $t->string('recipient_function')->nullable();
            $t->text('text');
            $t->string('tooltip')->nullable();
            $t->string('color')->nullable();
            $t->boolean('is_active');
            $this->standard($t);
            $t->unique(['organization_id', 'code']);
        });
        StrictSchema::harden('escalation_rules', [
            'escalation_rules_deadline_type_check' => '"deadline_type" in (\'statutory\', \'internal\', \'recommendation\')',
            'escalation_rules_recipient_check' => '"recipient" in (\'responsible\', \'superior\', \'management\', \'function\')',
        ]);

        Schema::create('responsibility_tasks', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('number');
            $t->string('title');
            $t->string('task_area')->nullable();
            $t->json('assignments');
            $this->standard($t);
            $t->unique(['organization_id', 'number']);
        });
        StrictSchema::harden('responsibility_tasks');

        Schema::create('sources', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('code');
            $t->string('title');
            $t->string('url')->nullable();
            $t->json('codex')->nullable();
            $this->standard($t);
            $t->unique(['organization_id', 'code']);
        });
        StrictSchema::harden('sources');

        Schema::create('source_changes', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('source_code');
            $t->string('change_type');
            $t->date('valid_from')->nullable();
            $t->text('remark')->nullable();
            $t->date('reported_on');
            $t->uuid('codex_event_id')->nullable();
            $this->standard($t);
            $t->unique(['organization_id', 'codex_event_id']);
        });
        StrictSchema::harden('source_changes', [
            'source_changes_change_type_check' => '"change_type" in (\'new_version\', \'validity\', \'repealed\', \'renumbered\')',
        ]);

        Schema::create('modules', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('module_key');
            $t->string('name');
            $t->text('purpose')->nullable();
            $t->boolean('is_reachable');
            $this->standard($t);
            $t->unique(['organization_id', 'module_key']);
        });
        StrictSchema::harden('modules');

        Schema::create('module_operations', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->foreignUuid('module_id')->constrained('modules')->cascadeOnDelete();
            $t->string('operation_key');
            $t->string('title');
            $t->json('parameters');
            $t->json('results');
            $t->string('response_type');
            $t->boolean('is_active');
            $this->standard($t);
            $t->unique(['organization_id', 'operation_key']);
            $t->index('module_id');
        });
        StrictSchema::harden('module_operations', [
            'module_operations_response_type_check' => '"response_type" in (\'immediate\', \'callback\')',
        ]);

        Schema::create('module_events', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->foreignUuid('module_id')->constrained('modules')->cascadeOnDelete();
            $t->string('event_key');
            $t->string('title');
            $t->string('event_type');
            $t->json('payload_fields');
            $t->json('fixed_values');
            $t->boolean('is_active');
            $this->standard($t);
            $t->unique(['organization_id', 'event_key']);
            $t->index('module_id');
        });
        StrictSchema::harden('module_events', [
            'module_events_event_type_check' => '"event_type" in (\'record_created\', \'record_changed\', \'status_changed\')',
        ]);

        Schema::create('templates', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('code');
            $t->integer('version_number');
            $t->string('title');
            $t->string('template_group');
            $t->string('status');
            $t->text('description')->nullable();
            $t->string('process_number')->nullable();
            $t->string('process_category');
            $t->string('protection_need');
            $t->integer('review_interval_months')->nullable();
            $t->date('last_review_on')->nullable();
            $t->text('review_due_reason')->nullable();
            $t->date('valid_from')->nullable();
            $t->date('valid_until')->nullable();
            $t->text('process_documents')->nullable();
            $t->timestamp('released_at')->nullable();
            $t->uuid('released_by_id')->nullable();
            $t->string('origin');
            $t->integer('origin_version')->nullable();
            $t->json('origin_base')->nullable();
            $t->json('content');
            $this->standard($t);
            $t->unique(['organization_id', 'code']);
        });
        StrictSchema::harden('templates', [
            'templates_status_check' => '"status" in (\'draft\', \'released\', \'archived\')',
            'templates_process_category_check' => '"process_category" in (\'management\', \'core\', \'support\')',
            'templates_protection_need_check' => '"protection_need" in (\'normal\', \'high\', \'very_high\')',
            'templates_origin_check' => '"origin" in (\'eduksx_standard\', \'cantonal\', \'community\', \'own\', \'derived\')',
        ]);

        Schema::create('template_versions', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->foreignUuid('template_id')->constrained('templates')->cascadeOnDelete();
            $t->integer('version_number');
            $t->string('title');
            $t->timestamp('released_at');
            $t->uuid('released_by_id')->nullable();
            $t->text('change_reason');
            $t->json('content');
            $this->standard($t);
            $t->unique(['template_id', 'version_number']);
        });
        StrictSchema::harden('template_versions');

        Schema::create('template_reviews', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->foreignUuid('template_id')->constrained('templates')->cascadeOnDelete();
            $t->date('reviewed_on');
            $t->string('outcome');
            $t->text('remark')->nullable();
            $t->string('occasion')->nullable();
            $this->standard($t);
            $t->index(['organization_id', 'reviewed_on']);
            $t->index('template_id');
        });
        StrictSchema::harden('template_reviews', [
            'template_reviews_outcome_check' => '"outcome" in (\'unchanged\', \'change_needed\')',
        ]);

        Schema::create('runs', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('number');
            $t->uuid('template_id');
            $t->string('template_code');
            $t->integer('template_version');
            $t->string('title');
            $t->string('reference_date_label');
            $t->date('reference_on');
            $t->json('context');
            $t->string('status');
            $t->date('started_on');
            $t->date('completed_on')->nullable();
            $t->date('cancelled_on')->nullable();
            $t->text('cancel_reason')->nullable();
            $t->string('trigger_source')->nullable();
            $t->uuid('planner_date_id')->nullable();
            $t->uuid('parent_run_id')->nullable();
            $t->string('parent_step_code')->nullable();
            $t->json('process_owners');
            $this->standard($t);
            $t->unique(['organization_id', 'number']);
            $t->index(['organization_id', 'status']);
            $t->index(['organization_id', 'template_code']);
            $t->index('template_id');
            $t->index('parent_run_id');
            $t->index('planner_date_id');
        });
        StrictSchema::harden('runs', [
            'runs_status_check' => '"status" in (\'running\', \'paused\', \'completed\', \'cancelled\')',
        ]);

        Schema::create('run_steps', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->foreignUuid('run_id')->constrained('runs')->cascadeOnDelete();
            $t->string('code');
            $t->integer('position');
            $t->string('title');
            $t->string('role_code');
            $t->integer('offset_days');
            $t->json('predecessors');
            $t->json('informed');
            $t->string('step_type');
            $t->string('deadline_type');
            $t->json('options');
            $t->string('operation_key')->nullable();
            $t->json('parameter_template');
            $t->json('parameters')->nullable();
            $t->boolean('is_automatic');
            $t->json('condition')->nullable();
            $t->string('responsibility_number')->nullable();
            $t->text('source_text');
            $t->string('sub_template_code')->nullable();
            $t->integer('sub_offset_days');
            $t->json('approval_roles');
            $t->string('approval_quorum')->nullable();
            $t->string('status');
            $t->json('result')->nullable();
            $t->text('error')->nullable();
            $t->text('remark')->nullable();
            $t->date('done_on')->nullable();
            $t->text('done_by')->nullable();
            $t->string('delegated_to')->nullable();
            $t->uuid('child_run_id')->nullable();
            $t->json('escalation_levels');
            $t->boolean('is_branch_skipped');
            $t->boolean('is_added');
            $t->boolean('is_forced');
            $t->boolean('is_manual_only');
            $t->boolean('competence_checked');
            $t->json('authority_change')->nullable();
            $t->json('approval_votes')->nullable();
            $t->json('four_eyes')->nullable();
            $this->standard($t);
            $t->unique(['run_id', 'code']);
            $t->index(['organization_id', 'status']);
            $t->index('child_run_id');
        });
        StrictSchema::harden('run_steps', [
            'run_steps_step_type_check' => '"step_type" in (\'task\', \'call\', \'approval\', \'decision\', \'evidence\', \'appointment\', \'wait\', \'notification\', \'subprocess\')',
            'run_steps_deadline_type_check' => '"deadline_type" in (\'statutory\', \'internal\', \'recommendation\')',
            'run_steps_status_check' => '"status" in (\'waiting\', \'ready\', \'scheduled\', \'running\', \'done\', \'skipped\', \'failed\', \'cancelled\')',
        ]);

        Schema::create('substitutions', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('function_code');
            $t->string('substitute_code');
            $t->date('valid_from');
            $t->date('valid_until');
            $t->text('reason')->nullable();
            $this->standard($t);
            $t->index(['organization_id', 'valid_until']);
        });
        StrictSchema::harden('substitutions');

        // Termine aus EduKSX-Planner (KONZEPT-FLOW E25): nur, was Flow für Auslöser und Anzeige braucht. Geführt werden sie dort.
        Schema::create('planner_dates', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('external_id');
            $t->string('series_key');
            $t->string('title');
            $t->date('occurs_on');
            $t->boolean('is_cancelled');
            $this->standard($t);
            $t->unique(['organization_id', 'external_id']);
            $t->index(['organization_id', 'occurs_on']);
        });
        StrictSchema::harden('planner_dates');

        Schema::create('run_journal_entries', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->uuid('organization_id');
            $t->foreignUuid('run_id')->constrained('runs')->cascadeOnDelete();
            $t->date('day');
            $t->string('actor_label');
            $t->string('entry_type');
            $t->text('text');
            $t->text('reason')->nullable();
            $t->timestamp('occurred_at');
            $t->index('run_id');
            $t->index('organization_id');
        });
        StrictSchema::harden('run_journal_entries');

        Schema::create('operation_calls', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->uuid('organization_id');
            $t->foreignUuid('run_id')->constrained('runs')->cascadeOnDelete();
            $t->string('step_code');
            $t->string('title');
            $t->string('operation_key');
            $t->json('parameters');
            $t->string('status');
            $t->json('response')->nullable();
            $t->date('day');
            $t->timestamp('occurred_at');
            $t->index('run_id');
            $t->index('organization_id');
        });
        StrictSchema::harden('operation_calls', [
            'operation_calls_status_check' => '"status" in (\'ok\', \'accepted\', \'callback\', \'failed\')',
        ]);

        Schema::create('notices', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->uuid('organization_id');
            $t->string('function_code');
            $t->foreignUuid('run_id')->nullable()->constrained('runs')->cascadeOnDelete();
            $t->date('day');
            $t->text('text');
            $t->timestamp('occurred_at');
            $t->index(['organization_id', 'function_code', 'day']);
            $t->index('run_id');
        });
        StrictSchema::harden('notices');

        Schema::create('trigger_events', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->uuid('organization_id');
            $t->string('source');
            $t->string('template_code')->nullable();
            $t->uuid('run_id')->nullable();
            $t->string('outcome');
            $t->text('text');
            $t->date('day');
            $t->timestamp('occurred_at');
            $t->index(['organization_id', 'day']);
        });
        StrictSchema::harden('trigger_events', [
            'trigger_events_outcome_check' => '"outcome" in (\'started\', \'duplicate\', \'no_template\')',
        ]);

        Schema::create('trigger_keys', function (Blueprint $t): void {
            $t->id();
            $t->uuid('organization_id');
            $t->string('trigger_key', 400);
            $t->foreignUuid('run_id')->constrained('runs')->cascadeOnDelete();
            $t->unique(['organization_id', 'trigger_key']);
            $t->index('run_id');
        });
        StrictSchema::harden('trigger_keys');
    }

    public function down(): void
    {
        foreach (['trigger_keys', 'run_journal_entries', 'operation_calls', 'notices', 'trigger_events', 'planner_dates', 'substitutions', 'run_steps', 'runs', 'template_reviews', 'template_versions', 'templates', 'module_events', 'module_operations', 'modules', 'source_changes', 'sources', 'responsibility_tasks', 'escalation_rules', 'catalog_entries', 'functions'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function standard(Blueprint $t): void
    {
        $t->integer('lock_version')->default(1);
        $t->timestamps();
        $t->uuid('created_by_id')->nullable();
        $t->uuid('updated_by_id')->nullable();
    }
};
