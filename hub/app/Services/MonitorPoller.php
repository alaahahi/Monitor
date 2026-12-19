<?php

namespace App\Services;

use App\Models\HubSystem;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MonitorPoller
{
    public function __construct(
        protected SystemsRegistry $registry
    ) {}

    /**
     * Poll all enabled systems and return a unified snapshot.
     *
     * @return array{
     *     polled_at: string,
     *     totals: array{total: int, online: int, offline: int},
     *     systems: list<array<string, mixed>>,
     *     alerts: list<array<string, mixed>>
     * }
     */
    public function snapshot(bool $force = false): array
    {
        $cacheKey = 'hub:full_snapshot';
        $ttl = (int) config('systems.cache_ttl', 55);

        if (! $force && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $systems = $this->registry->enabledSystems();
        $polled = $this->pollMany($systems);
        $results = [];
        $alerts = [];

        foreach ($systems as $system) {
            $result = $polled[$system['id']];
            $results[] = $result;

            foreach ($result['alerts'] ?? [] as $alert) {
                $alerts[] = array_merge($alert, [
                    'system_id' => $system['id'],
                    'system_name' => $system['name'],
                    'system_color' => $system['color'] ?? '#38bdf8',
                ]);
            }
        }

        usort($alerts, function (array $a, array $b): int {
            return strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? ''));
        });

        $online = count(array_filter($results, fn (array $r) => ($r['ok'] ?? false) === true));

        $snapshot = [
            'polled_at' => now()->toIso8601String(),
            'totals' => [
                'total' => count($results),
                'online' => $online,
                'offline' => count($results) - $online,
            ],
            'systems' => $results,
            'alerts' => array_slice($alerts, 0, 50),
        ];

        Cache::put($cacheKey, $snapshot, $ttl);

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    public function pollSystem(array $system): array
    {
        return $this->pollMany([$system])[$system['id']];
    }

    /**
     * Polls in parallel, so one dead system does not delay the others.
     *
     * @param  list<array<string, mixed>>  $systems
     * @return array<string, array<string, mixed>> keyed by system id
     */
    public function pollMany(array $systems): array
    {
        if ($systems === []) {
            return [];
        }

        $latencies = [];
        $responses = Http::pool(function (Pool $pool) use ($systems, &$latencies) {
            foreach ($systems as $system) {
                $id = $system['id'];
                $pool->as($id)
                    ->timeout((int) ($system['timeout_sec'] ?? config('systems.http_timeout', 12)))
                    ->acceptJson()
                    ->withOptions(['on_stats' => function (TransferStats $stats) use ($id, &$latencies) {
                        $latencies[$id] = (int) round($stats->getTransferTime() * 1000);
                    }])
                    ->get($system['base_url'].($system['paths']['overview'] ?? '/monitor/api/overview'), [
                        'date' => now()->toDateString(),
                        'alert_limit' => 20,
                    ]);
            }
        });

        $results = [];
        foreach ($systems as $system) {
            $id = $system['id'];
            $results[$id] = $this->mapResponse($system, $responses[$id] ?? null, $latencies[$id] ?? null);
            $this->persistPollStatus($results[$id]);
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    protected function mapResponse(array $system, mixed $response, ?int $latency): array
    {
        $base = [
            'system_id' => $system['id'],
            'db_id' => $system['db_id'] ?? null,
            'project_key' => $system['project_key'] ?? null,
            'name' => $system['name'],
            'base_url' => $system['base_url'],
            'color' => $system['color'] ?? '#38bdf8',
            'tags' => $system['tags'] ?? [],
            'enabled' => $system['enabled'] ?? true,
            'polled_at' => now()->toIso8601String(),
            'ok' => false,
            'http_status' => null,
            'latency_ms' => $latency,
            'project' => null,
            'hostname' => null,
            'environment' => null,
            'status' => [],
            'metrics' => [],
            'alerts' => [],
            'alerts_count' => 0,
            'error' => null,
            'dashboard_url' => rtrim($system['base_url'], '/').'/monitor/dashboard',
        ];

        if ($response instanceof Throwable) {
            return array_merge($base, ['error' => 'Connection timeout/failed: '.$response->getMessage()]);
        }

        if (! $response instanceof Response) {
            return array_merge($base, ['error' => 'No response']);
        }

        $base['http_status'] = $response->status();

        if (! $response->successful()) {
            return array_merge($base, ['error' => 'HTTP '.$response->status()]);
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['status'])) {
            return array_merge($base, ['error' => 'Invalid JSON response']);
        }

        $alerts = is_array($payload['alerts'] ?? null) ? $payload['alerts'] : [];

        return array_merge($base, [
            'ok' => true,
            'project' => $payload['project'] ?? $system['name'],
            'hostname' => $payload['hostname'] ?? null,
            'environment' => $payload['environment'] ?? null,
            'status' => is_array($payload['status']) ? $payload['status'] : [],
            'metrics' => is_array($payload['metrics'] ?? null) ? $payload['metrics'] : [],
            'alerts' => $alerts,
            'alerts_count' => count($alerts),
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function persistPollStatus(array $result): void
    {
        $dbId = $result['db_id'] ?? null;
        if (! $dbId) {
            return;
        }

        $ok = (bool) ($result['ok'] ?? false);

        $payload = [
            'last_error' => $ok ? null : ($result['error'] ?? 'unknown'),
            'updated_at' => now(),
        ];

        if ($ok) {
            $payload['last_ok_at'] = now();
        }

        HubSystem::query()->whereKey($dbId)->update($payload);
    }
}
