<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Lokale Konten mit Pflicht zum zweiten Faktor, bis die Anmeldung über EduKSX-Ident folgt. Angelegt per Befehl oder in
| der Administration, keine Registrierung. TOTP-Schlüssel verschlüsselt, Wiederherstellungscodes als Hash.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('name', 120);
            $t->string('email', 254)->unique();
            $t->string('password');
            $t->string('role', 20);
            $t->json('functions');
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->integer('two_factor_last_step')->nullable();
            $t->date('last_login_on')->nullable();
            $t->timestamp('disabled_at')->nullable();
            $t->integer('lock_version')->default(1);
            $t->timestamps();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->index('organization_id');
        });
        StrictSchema::harden('users', [
            'users_role_check' => '"role" in (\'reader\', \'editor\', \'admin\')',
            'users_name_check' => 'length("name") between 1 and 120',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
