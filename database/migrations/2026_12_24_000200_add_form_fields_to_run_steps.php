<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Schrittart «Formular» mit eigenen Feldern (KONZEPT-FLOW E4). */
return new class extends Migration
{
    private const TYPES = "'task', 'call', 'approval', 'decision', 'evidence', 'appointment', 'wait', 'notification', 'subprocess'";

    public function up(): void
    {
        StrictSchema::addColumns('run_steps', function (Blueprint $t): void {
            $t->json('form_fields')->nullable();
        });
        StrictSchema::replaceChecks('run_steps', ['run_steps_step_type_check' => '"step_type" in ('.self::TYPES.", 'form')"]);
    }

    public function down(): void
    {
        // Ohne die Schrittart bleibt ein Formular als Nachweis lesbar
        DB::table('run_steps')->where('step_type', 'form')->update(['step_type' => 'evidence']);
        StrictSchema::replaceChecks('run_steps', ['run_steps_step_type_check' => '"step_type" in ('.self::TYPES.')']);
        Schema::table('run_steps', fn (Blueprint $t) => $t->dropColumn('form_fields'));
    }
};
