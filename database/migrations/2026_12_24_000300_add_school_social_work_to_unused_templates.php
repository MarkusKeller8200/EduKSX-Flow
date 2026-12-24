<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «Schulsozialarbeit» als Funktion beim Ein- und Austritt von Personal (Entscheid 2026-12-24). Der Grundbestand legt nur
 * fehlende Vorlagen an; bestehende erhalten den Wert hier, solange noch kein Ablauf nach ihnen lief und die Auswahl
 * unverändert ist. Was die Schule angepasst oder schon verwendet hat, bleibt.
 */
return new class extends Migration
{
    private const TEMPLATES = ['onboarding', 'offboarding', 'mutation', 'pekm', 'pakm', 'ictap', 'icton'];

    private const BEFORE = ['Lehrperson', 'Klassenlehrperson', 'Schulische Heilpädagogin/-pädagoge', 'Klassenassistenz', 'Vikarin/Vikar', 'Hausdienst', 'Schulverwaltung'];

    public function up(): void
    {
        foreach (DB::table('templates')->whereIn('code', self::TEMPLATES)->get(['id', 'content', 'origin_base']) as $template) {
            $content = $this->extend($template->content);
            if ($content === null || DB::table('runs')->where('template_id', $template->id)->exists()) {
                continue;
            }
            DB::table('templates')->where('id', $template->id)->update(['content' => $content, 'origin_base' => $this->extend($template->origin_base) ?? $template->origin_base]);
            foreach (DB::table('template_versions')->where('template_id', $template->id)->get(['id', 'content']) as $version) {
                DB::table('template_versions')->where('id', $version->id)->update(['content' => $this->extend($version->content) ?? $version->content]);
            }
        }
    }

    public function down(): void
    {
        // Der zusätzliche Wert stört nicht und bleibt
    }

    /** @return string|null Inhalt mit dem neuen Wert; null = Auswahl fehlt oder ist angepasst */
    private function extend(?string $json): ?string
    {
        $content = json_decode($json ?? '', true);
        foreach (is_array($content) ? ($content['fields'] ?? []) : [] as $i => $field) {
            if ($field['key'] === 'funktion' && $field['options'] === self::BEFORE) {
                $content['fields'][$i]['options'][] = 'Schulsozialarbeit';

                return (string) json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        return null;
    }
};
