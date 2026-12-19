<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\HubCheck;
use App\Models\HubError;
use App\Models\HubLicense;
use App\Models\HubSystem;
use App\Services\LicenseActivationPoller;
use App\Services\MonitorPoller;
use App\Services\RemoteMonitorClient;
use App\Services\ServerActivation;
use App\Services\SystemsRegistry;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class HubDashboardController extends Controller
{
    public function __construct(
        protected MonitorPoller $poller,
        protected SystemsRegistry $registry,
        protected RemoteMonitorClient $client,
        protected LicenseActivationPoller $licensePoller
    ) {}

    public function index(Request $request): View
    {
        $snapshot = $this->poller->snapshot(
            force: $request->boolean('refresh')
        );

        // Problems first: offline, then systems with alerts.
        $systems = collect($snapshot['systems'] ?? [])
            ->sortBy(fn (array $s) => $s['ok'] ? (($s['alerts_count'] ?? 0) > 0 ? 1 : 2) : 0)
            ->values();

        return view('hub.dashboard', [
            'snapshot' => $snapshot,
            'projects' => $systems->groupBy(fn (array $s) => $s['project_key'] ?? $s['name']),
            'history' => $this->history($systems->pluck('db_id')->filter()->all()),
            'records' => HubSystem::query()->get()->keyBy('id'),
            'topErrors' => HubError::query()->with('system')->whereNull('resolved_at')
                ->orderByDesc('last_seen_at')->limit(5)->get(),
            'dueLicenses' => HubLicense::query()->with('system')
                ->whereDate('renews_at', '<=', now()->addDays(30))->orderBy('renews_at')->limit(5)->get(),
            'templates' => config('systems.project_templates', []),
            'dueServers' => HubSystem::query()->whereNotNull('activated_until')->orderBy('activated_until')->get()
                ->filter(fn (HubSystem $s) => ServerActivation::daysLeft($s) <= ServerActivation::warningDays($s))
                ->values(),
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{uptime: ?float, beats: list<bool>, latency: list<?int>}>
     */
    protected function history(array $ids): array
    {
        $since = now()->subDay();
        $uptime = HubCheck::query()->whereIn('hub_system_id', $ids)->where('checked_at', '>=', $since)
            ->selectRaw('hub_system_id, AVG(CASE WHEN ok THEN 100.0 ELSE 0 END) as uptime')
            ->groupBy('hub_system_id')->pluck('uptime', 'hub_system_id');

        $history = [];
        foreach ($ids as $id) {
            $recent = HubCheck::query()->where('hub_system_id', $id)->orderByDesc('checked_at')->orderByDesc('id')
                ->limit(30)->get(['ok', 'latency_ms'])->reverse()->values();

            $history[$id] = [
                'uptime' => isset($uptime[$id]) ? round((float) $uptime[$id], 1) : null,
                'beats' => $recent->pluck('ok')->all(),
                'latency' => $recent->pluck('latency_ms')->all(),
            ];
        }

        return $history;
    }

    public function show(Request $request, string $slug): View
    {
        $system = $this->registry->find($slug);
        abort_if($system === null, 404);

        $tab = $request->query('tab', 'overview');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 20)));

        $result = $this->poller->pollSystem($system);

        $alertsPage = null;
        $logsPayload = null;
        $logError = null;
        $licenseInfo = null;

        $licenseSnapshot = $this->licensePoller->snapshot(false);
        foreach ($licenseSnapshot['systems'] ?? [] as $row) {
            if (($row['system_id'] ?? null) === $slug) {
                $licenseInfo = $row;
                break;
            }
        }

        if ($tab === 'license') {
            // Force refresh single system via full snapshot if missing
            if ($licenseInfo === null || $request->boolean('refresh')) {
                $licenseSnapshot = $this->licensePoller->snapshot(true);
                foreach ($licenseSnapshot['systems'] ?? [] as $row) {
                    if (($row['system_id'] ?? null) === $slug) {
                        $licenseInfo = $row;
                        break;
                    }
                }
            }
        }

        if ($tab === 'alerts') {
            $alerts = $this->client->alerts($system, ['page' => $page, 'per_page' => $perPage]);
            $data = $alerts['data'] ?? [];
            $alertsPage = new LengthAwarePaginator(
                $data['alerts'] ?? [],
                (int) ($data['total'] ?? count($data['alerts'] ?? [])),
                (int) ($data['per_page'] ?? $perPage),
                (int) ($data['page'] ?? $page),
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        if ($tab === 'logs') {
            $logs = $this->client->laravelLogs($system, array_filter([
                'level' => $request->query('level', 'ERROR'),
                'search' => $request->query('search'),
                'file' => $request->query('file'),
                'page' => $page,
                'per_page' => $perPage,
            ]));
            if (! ($logs['ok'] ?? false)) {
                $logError = $logs['error'] ?? 'fail';
            }
            $logsPayload = $logs['data'] ?? [];
        }

        return view('hub.system', [
            'system' => $system,
            'result' => $result,
            'tab' => $tab,
            'alertsPage' => $alertsPage,
            'logsPayload' => $logsPayload,
            'logError' => $logError,
            'licenseInfo' => $licenseInfo,
            'record' => $this->registry->findModel($slug),
        ]);
    }
}
