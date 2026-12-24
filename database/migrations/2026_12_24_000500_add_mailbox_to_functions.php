<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Funktionspostfach für Hinweise per E-Mail (KONZEPT-FLOW 3.3). */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::addColumns('functions', function (Blueprint $t): void {
            $t->string('mailbox', 254)->nullable();
            $t->bigInteger('mailed_notice_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('functions', fn (Blueprint $t) => $t->dropColumn(['mailbox', 'mailed_notice_id']));
    }
};
