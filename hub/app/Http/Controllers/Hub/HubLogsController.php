<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\RemoteMonitorClient;
use App\Services\SystemsRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $system = $selectedSlug ? $this->registry->find($selectedSlug) : null;

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(10, (int) $request->query('per_page', 25)));
        $level = $request->query('level', 'ERROR');
        $search = $request->query('search');
        $file = $request->query('file');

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

        if ($system) {
            $filesResult = $this->client->laravelLogFiles($system);
            $payload['files'] = $filesResult['data']['files'] ?? [];

            $logs = $this->client->laravelLogs($system, array_filter([
                'file' => $file,
                'level' => $level !== 'ALL' ? $level : null,
                'search' => $search,
                'page' => $page,
                'per_page' => $perPage,
            ], fn ($v) => $v !== null && $v !== ''));

            if (! ($logs['ok'] ?? false)) {
                $error = $logs['error'] ?? 'تعذر جلب اللوغات';
            } else {
                $payload = array_merge($payload, $logs['data'] ?? []);
                $payload['files'] = $filesResult['data']['files'] ?? ($payload['files'] ?? []);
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
            ],
            'error' => $error,
        ]);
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
