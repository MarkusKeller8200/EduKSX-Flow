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
use EduKSX\Core\Security\SecurityLogReader;
use EduKSX\Core\System\SystemOverview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration: nur Zahlen, Systemzustand, Sicherungen und Sicherheitsprotokoll, keine Inhalte von Abläufen. */
class OverviewController extends Controller
{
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

    public function securityLog(Request $request): Response
    {
        // Passkeys und Befehle protokolliert der Core ohne Organisation; je Instanz gibt es nur eine Schule
        $platform = $request->query('bereich') === 'plattform';
        $number = max(1, $request->integer('seite', 1));
        $page = $platform ? SecurityLogReader::platformPage([], $number) : SecurityLogReader::page(Organization::id(), [], $number);
        $names = User::query()->whereIn('id', array_filter(array_column($page['entries'], 'actor_id')))->pluck('name', 'id');

        return Inertia::render('admin/security-log', ['platform' => $platform, 'page' => $page['page'], 'more' => $page['more'], 'entries' => array_map(fn (array $e): array => [
            'id' => $e['event_id'], 'at' => $e['occurred_at'], 'action' => $e['action'], 'actor' => $names[$e['actor_id'] ?? ''] ?? ($e['actor_type'] === 'user' ? 'Konto' : 'System'), 'result' => $e['result'], 'reason' => $e['reason'],
        ], $page['entries'])]);
    }
}
