<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\RemoteMonitorClient;
use App\Services\SystemsRegistry;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class HubLogsController extends Controller
{
    public function __construct(
        protected SystemsRegistry $registry,
        protected RemoteMonitorClient $client
    ) {}

    public function index(Request $request): View
    {
        $systems = $this->registry->enabledSystems();
        $selectedSlug = $request->query('system', $systems[0]['id'] ?? null);
        $system = $selectedSlug && $selectedSlug !== 'all' ? $this->registry->find($selectedSlug) : null;
        $date = (string) $request->query('date');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(10, (int) $request->query('per_page', 25)));
        $level = $request->query('level', 'ERROR');
        $search = $request->query('search');
        $file = $request->query('file');
        // The remote reader has no date filter; searching for the date works with every module version.
        $remoteSearch = $search ?: ($date ?: null);

        $payload = [
            'entries' => [],
            'total' => 0,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => 1,
            'file' => $file,
            'files' => [],
        ];
        $error = null;

        if ($selectedSlug === 'all') {
            [$payload, $error] = $this->allSystems($systems, $level, $remoteSearch, $date, $page, $perPage, $payload);
        }

        if ($system) {
            $filesResult = $this->client->laravelLogFiles($system);
            $payload['files'] = $filesResult['data']['files'] ?? [];

            $logs = $this->client->laravelLogs($system, array_filter([
                'file' => $file,
                'level' => $level !== 'ALL' ? $level : null,
                'search' => $remoteSearch,
                'page' => $page,
                'per_page' => $perPage,
            ], fn ($v) => $v !== null && $v !== ''));

            if (! ($logs['ok'] ?? false)) {
                $error = $logs['error'] ?? 'تعذر جلب اللوغات';
            } else {
                $payload = array_merge($payload, $logs['data'] ?? []);
                $payload['files'] = $filesResult['data']['files'] ?? ($payload['files'] ?? []);
                if ($date !== '') {
                    $payload['entries'] = array_values(array_filter(
                        $payload['entries'],
                        fn ($e) => str_starts_with((string) ($e['timestamp'] ?? ''), $date)
                    ));
                }
            }
        }

        return view('hub.logs.index', [
            'systems' => $systems,
            'system' => $system,
            'selectedSlug' => $selectedSlug,
            'payload' => $payload,
            'filters' => [
                'level' => $level,
                'search' => $search,
                'file' => $file,
                'per_page' => $perPage,
                'date' => $date,
            ],
            'error' => $error,
        ]);
    }

    /**
     * The newest entries of every system merged into one list.
     *
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    protected function allSystems(array $systems, string $level, ?string $search, string $date, int $page, int $perPage, array $payload): array
    {
        $responses = $systems === [] ? [] : Http::pool(function (Pool $pool) use ($systems, $level, $search) {
            foreach ($systems as $system) {
                $pool->as($system['id'])->timeout(min(10, (int) ($system['timeout_sec'] ?: 10)))->acceptJson()
                    ->get($system['base_url'].$system['paths']['laravel_logs'], array_filter([
                        'level' => $level !== 'ALL' ? $level : null,
                        'search' => $search,
                        'per_page' => 100,
                        'limit' => 100,
                    ]));
            }
        });

        $entries = [];
        $failed = [];
        foreach ($systems as $system) {
            $response = $responses[$system['id']] ?? null;
            if (! $response instanceof Response || ! $response->successful()) {
                $failed[] = $system['name'];

                continue;
            }
            foreach ($response->json('entries') ?? [] as $entry) {
                if ($date === '' || str_starts_with((string) ($entry['timestamp'] ?? ''), $date)) {
                    $entries[] = $entry + ['system_name' => $system['name']];
                }
            }
        }

        usort($entries, fn ($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));

        $payload['total'] = count($entries);
        $payload['entries'] = array_slice($entries, ($page - 1) * $perPage, $perPage);

        return [$payload, $failed === [] ? null : 'تعذر جلب: '.implode('، ', $failed)];
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->validate([
            'system' => ['required', 'string'],
            'targets' => ['required', 'array', 'min:1'],
            'targets.*' => ['in:laravel,monitor,alerts,all'],
        ]);

        $system = $this->registry->find($request->input('system'));
        abort_if($system === null, 404);

        if (! config('systems.clear_token')) {
            return back()->with('error', 'عرّف HUB_CLEAR_TOKEN في .env للـ Hub و MONITOR_CLEAR_TOKEN بنفس القيمة على النظام الهدف');
        }

        $result = $this->client->clearLogs($system, $request->input('targets'));

        if (! ($result['ok'] ?? false)) {
            return back()->with('error', 'فشل التفريغ: '.($result['error'] ?? ($result['body']['error'] ?? 'unknown')));
        }

        return back()->with('success', 'تم تفريغ اللوغات لـ '.$system['name']);
    }
}
