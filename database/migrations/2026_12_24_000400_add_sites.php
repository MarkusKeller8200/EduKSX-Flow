<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Schulhäuser (KONZEPT-FLOW 3.7): Katalog, Zuteilung der Konten und Schulhaus eines Ablaufs. Leer heisst ganze Schule. */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::replaceChecks('catalog_entries', ['catalog_entries_catalog_check' => '"catalog" in (\'competence\', \'task_area\', \'site\')']);
        StrictSchema::addColumns('users', function (Blueprint $t): void {
            $t->json('sites')->nullable();
        });
        StrictSchema::addColumns('runs', function (Blueprint $t): void {
            $t->string('site_code')->nullable();
            $t->index(['organization_id', 'site_code']);
        });
    }

    public function down(): void
    {
        Schema::table('runs', function (Blueprint $t): void {
            $t->dropIndex(['organization_id', 'site_code']);
        });
        Schema::table('runs', fn (Blueprint $t) => $t->dropColumn('site_code'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('sites'));
        DB::table('catalog_entries')->where('catalog', 'site')->delete();
        StrictSchema::replaceChecks('catalog_entries', ['catalog_entries_catalog_check' => '"catalog" in (\'competence\', \'task_area\')']);
    }
};
