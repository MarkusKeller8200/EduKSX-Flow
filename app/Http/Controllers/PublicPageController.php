<?php

namespace App\Http\Controllers;

use App\Support\AppVersion;
use App\Support\FlowSettings;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Öffentliche Seiten: ohne Anmeldung, ohne Personendaten. */
class PublicPageController extends Controller
{
    /** Adresse → Seite */
    public const PAGES = ['hilfe' => 'help', 'entwickler' => 'developers', 'ki-hinweise' => 'ai', 'datenschutz' => 'privacy', 'rechtliches' => 'legal', 'impressum' => 'imprint'];

    public function show(string $page, Settings $settings): Response
    {
        $operator = [];
        foreach (FlowSettings::OPERATOR as $key) {
            $operator[substr($key, strlen('operator.'))] = $settings->string($key);
        }

        return Inertia::render("public/{$page}", [
            'operator' => $operator,
            'retention' => ['runs' => $settings->int(FlowSettings::RETENTION), 'logs' => $settings->int(FlowSettings::LOG_RETENTION)],
            'repository' => config('flow.footer.repository'),
            'components' => $page === 'legal' ? $this->components() : [],
        ]);
    }

    public function versions(): Response
    {
        return Inertia::render('public/versions', ['current' => AppVersion::current(), 'changelog' => $this->file('CHANGELOG.md')]);
    }

    public function api(): Response
    {
        return Inertia::render('public/api', ['spec' => json_decode($this->file('openapi/flow-v1.json'), true)]);
    }

    public function openapi(Request $request): JsonResponse|HttpResponse
    {
        return ETag::publicJson($request, json_decode($this->file('openapi/flow-v1.json')), 3600);
    }

    private function file(string $path): string
    {
        return is_file(base_path($path)) ? (string) file_get_contents(base_path($path)) : '';
    }

    /** @return list<array<string, mixed>> Fremdkomponenten aus docs/third-party.json */
    private function components(): array
    {
        $data = json_decode($this->file('docs/third-party.json'), true);
        $list = is_array($data) ? ($data['items'] ?? []) : [];

        return is_array($list) ? array_values(array_filter($list, is_array(...))) : [];
    }
}
