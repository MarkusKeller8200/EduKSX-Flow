<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutgoingEvent;
use App\Models\Run;
use App\Models\Template;
use App\Models\User;
use App\Support\Organization;
use App\Support\Today;
use EduKSX\Core\Backup\BackupEntry;
use EduKSX\Core\Backup\BackupStore;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\AuditPurpose;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Security\SecurityLogReader;
use EduKSX\Core\System\SystemOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration: nur Zahlen, Systemzustand, Sicherungen und Sicherheitsprotokoll, keine Inhalte von Abläufen. */
class OverviewController extends Controller
{
    /** Zweck der Abfrage im Sicherheitsprotokoll; gilt für dieses Konto und diese Sitzung. */
    private const PURPOSE = 'flow.audit_purpose';

    private const PURPOSE_MINUTES = 60;

    public function index(): Response
    {
        $runs = Run::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('admin/overview', [
            'counts' => [
                'users' => User::query()->where('organization_id', Organization::id())->whereNull('disabled_at')->count(),
                'locked' => User::query()->where('organization_id', Organization::id())->whereNotNull('disabled_at')->count(),
                'templates' => Template::query()->where('status', 'released')->count(),
                'running' => (int) ($runs['running'] ?? 0) + (int) ($runs['paused'] ?? 0),
                'ended' => (int) ($runs['completed'] ?? 0) + (int) ($runs['cancelled'] ?? 0),
                'undelivered' => OutgoingEvent::query()->where('status', 'failed')->count(),
            ],
            'gateway' => config('flow.gateway'), 'simulation' => Today::simulationEnabled(),
        ]);
    }

    public function system(): Response
    {
        return Inertia::render('admin/system', ['system' => SystemOverview::toArray(), 'backups' => array_map(fn (BackupEntry $b): array => $b->toPublicArray(), array_slice(BackupStore::entries(), 0, 50))]);
    }

    /**
     * Zuerst Zweck und Geschäftsnummer ({@see AuditPurpose}, KONZEPT-ROLLEN §8g AI3), ohne sie zeigt die Seite nichts. Jede gezeigte
     * Seite steht damit im Protokoll.
     */
    public function securityLog(Request $request): Response
    {
        // Passkeys und Befehle protokolliert der Core ohne Organisation; je Instanz gibt es nur eine Schule
        $platform = $request->query('bereich') === 'plattform';
        $purpose = $this->purpose($request);
        if ($purpose === null) {
            return Inertia::render('admin/security-log', ['platform' => $platform, 'purpose' => null, 'page' => 1, 'more' => false, 'entries' => []]);
        }
        $number = max(1, $request->integer('seite', 1));
        $page = $platform ? SecurityLogReader::platformPage([], $number) : SecurityLogReader::page(Organization::id(), $purpose, [], $number);
        SecurityLog::step('access.audit.viewed', null, 'ok', Organization::id(), [...$purpose->details(), 'area' => $platform ? 'platform' : 'organization', 'page' => $page['page']], null, new Actor('user', self::account($request)));
        $names = User::query()->whereIn('id', array_filter(array_column($page['entries'], 'actor_id')))->pluck('name', 'id');

        return Inertia::render('admin/security-log', ['platform' => $platform, 'purpose' => $purpose->details(), 'page' => $page['page'], 'more' => $page['more'], 'entries' => array_map(fn (array $e): array => [
            'id' => $e['event_id'], 'at' => $e['occurred_at'], 'action' => $e['action'], 'actor' => $names[$e['actor_id'] ?? ''] ?? ($e['actor_type'] === 'user' ? 'Konto' : 'System'), 'result' => $e['result'], 'reason' => $e['reason'],
        ], $page['entries'])]);
    }

    /** Zweck wählen oder ändern. Beides steht nur in der Sitzung, nie in der Adresse. */
    public function securityLogPurpose(Request $request): RedirectResponse
    {
        $category = $request->input('purpose');
        $case = $request->input('case');
        $back = redirect()->route('admin.security-log', $request->input('area') === 'platform' ? ['bereich' => 'plattform'] : []);
        $category = is_string($category) ? $category : '';
        $case = is_string($case) ? trim($case) : '';
        if (AuditPurpose::problems($category, $case) !== []) {
            // ohne die Eingabe zu merken: dort könnte ein Name stehen
            return $back->withErrors(array_filter([
                'purpose' => in_array($category, AuditPurpose::CATEGORIES, true) ? null : 'Bitte einen Zweck wählen.',
                'case' => preg_match(AuditPurpose::CASE_PATTERN, $case) === 1 ? null : 'Bitte die Geschäftsnummer angeben, zum Beispiel ISV-2027-0042. Sie enthält eine Ziffer, keine Leerzeichen und nie einen Namen.',
            ]));
        }
        $request->session()->put(self::PURPOSE, ['category' => $category, 'case' => $case, 'who' => [Organization::id(), self::account($request)], 'at' => now()->getTimestamp()]);

        return $back;
    }

    private function purpose(Request $request): ?AuditPurpose
    {
        $stored = $request->session()->get(self::PURPOSE);
        if (! is_array($stored) || ($stored['who'] ?? null) !== [Organization::id(), self::account($request)] || ! is_int($stored['at'] ?? null)
            || now()->getTimestamp() - $stored['at'] >= self::PURPOSE_MINUTES * 60
            || ! is_string($stored['category'] ?? null) || ! is_string($stored['case'] ?? null) || AuditPurpose::problems($stored['category'], $stored['case']) !== []) {
            $request->session()->forget(self::PURPOSE);

            return null;
        }

        return new AuditPurpose($stored['category'], $stored['case']);
    }

    private static function account(Request $request): string
    {
        return (string) $request->user()?->getAuthIdentifier();
    }
}
