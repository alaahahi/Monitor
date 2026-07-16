<?php

namespace App\Services;

use App\Models\HubSystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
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
        $results = [];
        $alerts = [];

        foreach ($systems as $system) {
            $result = $this->pollSystem($system);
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
        $timeout = (int) ($system['timeout_sec'] ?? config('systems.http_timeout', 12));
        $path = $system['paths']['overview'] ?? '/monitor/api/overview';
        $url = $system['base_url'].$path;
        $started = microtime(true);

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
            'latency_ms' => null,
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

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($url, [
                    'date' => now()->toDateString(),
                    'alert_limit' => 20,
                ]);

            $latency = (int) round((microtime(true) - $started) * 1000);
            $base['latency_ms'] = $latency;
            $base['http_status'] = $response->status();

            if (! $response->successful()) {
                $base['error'] = 'HTTP '.$response->status();
                $this->persistPollStatus($base);

                return $base;
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                $base['error'] = 'Invalid JSON response';
                $this->persistPollStatus($base);

                return $base;
            }

            $alerts = is_array($payload['alerts'] ?? null) ? $payload['alerts'] : [];

            $result = array_merge($base, [
                'ok' => true,
                'project' => $payload['project'] ?? $system['name'],
                'hostname' => $payload['hostname'] ?? null,
                'environment' => $payload['environment'] ?? null,
                'status' => is_array($payload['status'] ?? null) ? $payload['status'] : [],
                'metrics' => is_array($payload['metrics'] ?? null) ? $payload['metrics'] : [],
                'alerts' => $alerts,
                'alerts_count' => count($alerts),
                'error' => null,
            ]);
            $this->persistPollStatus($result);

            return $result;
        } catch (ConnectionException $e) {
            $base['latency_ms'] = (int) round((microtime(true) - $started) * 1000);
            $base['error'] = 'Connection timeout/failed: '.$e->getMessage();
            $this->persistPollStatus($base);

            return $base;
        } catch (RequestException $e) {
            $base['latency_ms'] = (int) round((microtime(true) - $started) * 1000);
            $base['http_status'] = $e->response?->status();
            $base['error'] = 'Request failed: '.$e->getMessage();
            $this->persistPollStatus($base);

            return $base;
        } catch (Throwable $e) {
            $base['latency_ms'] = (int) round((microtime(true) - $started) * 1000);
            $base['error'] = $e->getMessage();
            $this->persistPollStatus($base);

            return $base;
        }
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
