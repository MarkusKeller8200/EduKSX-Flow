<?php

use App\Support\BaseData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Geklärte Quellen und Fristen (Entscheide 2026-12-28, FLW-P-01) in bestehende Vorlagen übernehmen. Der Grundbestand legt
 * nur fehlende Vorlagen an. Unveränderte erhalten hier eine neue Version; laufende Abläufe bleiben auf ihrer Fassung (E10).
 * Angepasste Vorlagen bleiben unverändert, die Bibliothek zeigt dort die Aktualisierung an.
 */
return new class extends Migration
{
    private const REASON = 'Quellen und Fristen geklärt (Entscheide vom 28.12.2026)';

    public function up(): void
    {
        foreach (BaseData::read('templates') as $standard) {
            foreach (DB::table('templates')->where('code', $standard['code'])->where('status', '!=', 'archived')->where('origin_version', '<', $standard['origin_version'])->get() as $template) {
                $content = json_decode($template->content, true);
                if ($content != json_decode($template->origin_base ?? 'null', true)) {
                    continue;
                }
                $new = (string) json_encode($standard['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $latest = DB::table('template_versions')->where('template_id', $template->id)->orderByDesc('version_number')->first();
                $released = $template->status === 'released' && $latest !== null;
                $number = $released ? $template->version_number + 1 : $template->version_number;
                DB::table('templates')->where('id', $template->id)->update(['content' => $new, 'origin_base' => $new, 'origin_version' => $standard['origin_version'], 'version_number' => $number] + ($released ? ['released_at' => now(), 'released_by_id' => null] : []));
                if ($released) {
                    DB::table('template_versions')->insert([...(array) $latest, 'id' => (string) Str::uuid7(), 'version_number' => $number, 'released_at' => now(), 'released_by_id' => null, 'change_reason' => self::REASON, 'content' => $new, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        // Frühere Fassungen bleiben als Versionen erhalten
    }
};
