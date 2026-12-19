<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class RemoteMonitorClient
{
    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    public function laravelLogs(array $system, array $query = []): array
    {
        return $this->get($system, $system['paths']['laravel_logs'] ?? '/monitor/api/laravel-logs', $query);
    }

    /**
     * The request records of one day, used for the performance page.
     *
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    public function requestLogs(array $system, array $query = []): array
    {
        return $this->get($system, $system['paths']['logs'] ?? '/monitor/api/logs', $query);
    }

    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    public function laravelLogFiles(array $system): array
    {
        return $this->get($system, $system['paths']['laravel_log_files'] ?? '/monitor/api/laravel-log-files');
    }

    /**
     * @param  array<string, mixed>  $system
     * @return array<string, mixed>
     */
    public function alerts(array $system, array $query = []): array
    {
        return $this->get($system, $system['paths']['alerts'] ?? '/monitor/api/alerts', $query);
    }

    /**
     * @param  array<string, mixed>  $system
     * @param  list<string>  $targets
     * @return array<string, mixed>
     */
    public function clearLogs(array $system, array $targets = ['all']): array
    {
        $timeout = (int) ($system['timeout_sec'] ?? config('systems.http_timeout', 12));
        $url = rtrim($system['base_url'], '/').($system['paths']['clear_logs'] ?? '/monitor/api/clear-logs');
        $token = (string) config('systems.clear_token', '');

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders($token !== '' ? ['X-Monitor-Token' => $token] : [])
                ->post($url, [
                    'targets' => $targets,
                    'token' => $token,
                ]);

            $json = $response->json();

            return [
                'ok' => $response->successful() && (($json['ok'] ?? false) === true),
                'http_status' => $response->status(),
                'body' => is_array($json) ? $json : [],
                'error' => $response->successful() ? null : ('HTTP '.$response->status()),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'http_status' => null,
                'body' => [],
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $system
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function get(array $system, string $path, array $query = []): array
    {
        $timeout = (int) ($system['timeout_sec'] ?? config('systems.http_timeout', 12));
        $url = rtrim($system['base_url'], '/').$path;

        try {
            $response = Http::timeout($timeout)->acceptJson()->get($url, $query);
            $json = $response->json();

            return [
                'ok' => $response->successful(),
                'http_status' => $response->status(),
                'data' => is_array($json) ? $json : [],
                'error' => $response->successful() ? null : ('HTTP '.$response->status()),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'http_status' => null,
                'data' => [],
                'error' => $e->getMessage(),
            ];
        }
    }
}
