<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LicenseActivationPoller
{
    public function __construct(
        protected SystemsRegistry $registry
    ) {}

    /**
     * @return array{
     *   polled_at: string,
     *   totals: array{total:int, activated:int, valid:int, expired:int, inactive:int, unsupported:int},
     *   systems: list<array<string, mixed>>
     * }
     */
    public function snapshot(bool $force = false): array
    {
        $cacheKey = 'hub:license_activations';
        $ttl = (int) config('systems.cache_ttl', 55);

        if (! $force && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $systems = $this->registry->enabledSystems();
        $results = [];

        if (count($systems) > 0) {
            $responses = Http::pool(function (Pool $pool) use ($systems) {
                foreach ($systems as $system) {
                    $timeout = min(10, (int) ($system['timeout_sec'] ?? 10));
                    $path = $system['paths']['license_status'] ?? '/api/license/status';
                    $url = rtrim($system['base_url'], '/').$path;
                    $pool->as($system['id'])
                        ->timeout($timeout)
                        ->acceptJson()
                        ->get($url);
                }
            });

            foreach ($systems as $system) {
                $results[] = $this->mapResult($system, $responses[$system['id']] ?? null);
            }
        }

        $totals = [
            'total' => count($results),
            'activated' => 0,
            'valid' => 0,
            'expiring' => 0,
            'expired' => 0,
            'inactive' => 0,
            'unsupported' => 0,
        ];

        foreach ($results as $row) {
            $state = $row['state'] ?? 'unsupported';
            if (isset($totals[$state])) {
                $totals[$state]++;
            }
            if (($row['activated'] ?? false) === true) {
                $totals['activated']++;
            }
        }

        $snapshot = [
            'polled_at' => now()->toIso8601String(),
            'totals' => $totals,
            'systems' => $results,
        ];

        Cache::put($cacheKey, $snapshot, $ttl);

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    protected function mapResult(array $system, mixed $response): array
    {
        $base = [
            'system_id' => $system['id'],
            'db_id' => $system['db_id'] ?? null,
            'project_key' => $system['project_key'] ?? null,
            'name' => $system['name'],
            'base_url' => $system['base_url'],
            'color' => $system['color'] ?? '#38bdf8',
            'ok' => false,
            'state' => 'unsupported',
            'activated' => false,
            'valid' => false,
            'type' => null,
            'domain' => null,
            'server_domain' => null,
            'fingerprint' => null,
            'expires_at' => null,
            'days_remaining' => null,
            'activated_at' => null,
            'last_verified_at' => null,
            'message' => null,
            'error' => null,
            'activate_url' => rtrim($system['base_url'], '/').'/license/activate',
            'status_url' => rtrim($system['base_url'], '/').'/license/status',
        ];

        if ($response instanceof \Throwable) {
            $base['error'] = $response->getMessage();
            $base['state'] = 'inactive';
            $base['message'] = 'تعذر الاتصال';

            return $base;
        }

        if (! $response || ! method_exists($response, 'successful')) {
            $base['error'] = 'No response';
            $base['state'] = 'inactive';

            return $base;
        }

        if ($response->status() === 404) {
            $base['ok'] = true;
            $base['state'] = 'unsupported';
            $base['message'] = 'لا يوجد API ترخيص على هذا النظام';

            return $base;
        }

        if (! $response->successful()) {
            $base['error'] = 'HTTP '.$response->status();
            $base['state'] = 'inactive';
            $base['message'] = 'فشل جلب حالة الترخيص';

            return $base;
        }

        $json = $response->json();
        if (! is_array($json)) {
            $base['error'] = 'Invalid JSON';
            $base['state'] = 'inactive';

            return $base;
        }

        $license = is_array($json['license'] ?? null) ? $json['license'] : [];
        $server = is_array($json['server'] ?? null) ? $json['server'] : [];

        $activated = (bool) ($license['activated'] ?? false);
        $valid = (bool) ($license['valid'] ?? false);
        $expiresAt = $license['expires_at'] ?? null;
        $days = $license['days_remaining'] ?? null;

        $state = 'inactive';
        if (! $activated) {
            $state = 'inactive';
        } elseif (! $valid || ($days !== null && (int) $days < 0)) {
            $state = 'expired';
        } elseif ($days !== null && (int) $days <= 30) {
            $state = 'expiring';
        } else {
            $state = 'valid';
        }

        return array_merge($base, [
            'ok' => true,
            'state' => $state,
            'activated' => $activated,
            'valid' => $valid,
            'type' => $license['type'] ?? null,
            'domain' => $license['domain'] ?? null,
            'server_domain' => $server['domain'] ?? null,
            'fingerprint' => $server['fingerprint'] ?? null,
            'expires_at' => $expiresAt,
            'days_remaining' => $days,
            'activated_at' => $license['activated_at'] ?? null,
            'last_verified_at' => $license['last_verified_at'] ?? null,
            'message' => $license['message'] ?? null,
            'error' => null,
        ]);
    }
}
