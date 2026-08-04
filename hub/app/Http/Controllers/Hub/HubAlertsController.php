<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\MonitorPoller;
use App\Services\RemoteMonitorClient;
use App\Services\SystemsRegistry;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class HubAlertsController extends Controller
{
    public function __construct(
        protected SystemsRegistry $registry,
        protected RemoteMonitorClient $client,
        protected MonitorPoller $poller
    ) {}

    public function index(Request $request): View
    {
        $systems = $this->registry->enabledSystems();
        $selectedSlug = $request->query('system');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(5, (int) $request->query('per_page', 20)));

        $targets = $systems;
        if ($selectedSlug) {
            $targets = array_values(array_filter($systems, fn ($s) => $s['id'] === $selectedSlug));
        }

        $rows = [];
        $errors = [];

        if (count($targets) > 0) {
            $responses = Http::pool(function (Pool $pool) use ($targets) {
                foreach ($targets as $system) {
                    $timeout = min(8, (int) ($system['timeout_sec'] ?? 8));
                    $url = rtrim($system['base_url'], '/').($system['paths']['alerts'] ?? '/monitor/api/alerts');
                    $pool->as($system['id'])
                        ->timeout($timeout)
                        ->acceptJson()
                        ->get($url, ['page' => 1, 'per_page' => 100]);
                }
            });

            foreach ($targets as $system) {
                $response = $responses[$system['id']] ?? null;
                if (! $response || $response instanceof \Throwable || ! $response->successful()) {
                    $msg = $response instanceof \Throwable
                        ? $response->getMessage()
                        : ('HTTP '.($response?->status() ?? 'fail'));
                    $errors[] = $system['name'].': '.$msg;
                    continue;
                }

                $payload = $response->json();
                foreach (($payload['alerts'] ?? []) as $alert) {
                    $rows[] = array_merge($alert, [
                        'system_id' => $system['id'],
                        'system_name' => $system['name'],
                        'system_color' => $system['color'] ?? '#38bdf8',
                    ]);
                }
            }
        }

        // Fallback: snapshot cache if remotes failed entirely
        if (count($rows) === 0 && count($errors) > 0) {
            $snapshot = $this->poller->snapshot(false);
            foreach ($snapshot['alerts'] ?? [] as $alert) {
                if ($selectedSlug && ($alert['system_id'] ?? null) !== $selectedSlug) {
                    continue;
                }
                $rows[] = $alert;
            }
        }

        usort($rows, fn ($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));

        $total = count($rows);
        $slice = array_slice($rows, ($page - 1) * $perPage, $perPage);
        $paginator = new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('hub.alerts.index', [
            'alerts' => $paginator,
            'systems' => $systems,
            'selectedSlug' => $selectedSlug,
            'error' => count($errors) ? implode(' | ', array_slice($errors, 0, 3)) : null,
        ]);
    }
}
