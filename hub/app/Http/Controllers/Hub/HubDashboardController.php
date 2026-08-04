<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\LicenseActivationPoller;
use App\Services\MonitorPoller;
use App\Services\RemoteMonitorClient;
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

        $systems = $snapshot['systems'] ?? [];
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 12;
        $total = count($systems);
        $slice = array_slice($systems, ($page - 1) * $perPage, $perPage);
        $paginator = new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('hub.dashboard', [
            'snapshot' => $snapshot,
            'systemsPage' => $paginator,
        ]);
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
        ]);
    }
}
