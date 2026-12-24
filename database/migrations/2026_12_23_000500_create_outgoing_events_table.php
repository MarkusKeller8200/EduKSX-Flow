<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Postausgang für Ereignisse an andere Module (KONZEPT-FLOW 7, NF-02): entsteht mit der Änderung in derselben Transaktion,
| wird danach zugestellt und bei einem Ausfall wiederholt. Nur Kennungen, keine Personendaten (Plattform SP7).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outgoing_events', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id');
            $t->uuid('organization_id');
            $t->string('target_module');
            $t->string('type');
            $t->json('payload');
            $t->string('status');
            $t->integer('attempts');
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->string('last_error')->nullable();
            $t->timestamp('created_at');
            $t->unique(['event_id', 'target_module']);
            $t->index(['status', 'next_attempt_at']);
            $t->index('organization_id');
        });
        StrictSchema::harden('outgoing_events', [
            'outgoing_events_status_check' => '"status" in (\'pending\', \'delivered\', \'failed\')',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_events');
    }
};
