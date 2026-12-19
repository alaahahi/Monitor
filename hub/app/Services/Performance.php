<?php

namespace App\Services;

/**
 * Performance of one site for one day, computed from the request records it already keeps,
 * so no site has to be updated for it.
 */
class Performance
{
    /** Apdex threshold: faster is satisfying, up to four times slower is tolerable. */
    public const APDEX_MS = 500;

    private const LIMIT = 2000;

    public function __construct(protected RemoteMonitorClient $client) {}

    /** @return array<string, mixed> */
    public function report(array $system, string $date): array
    {
        $response = $this->client->requestLogs($system, ['type' => 'request', 'date' => $date, 'limit' => self::LIMIT]);

        if (! $response['ok']) {
            return ['error' => $response['error'] ?? 'تعذر الاتصال', 'count' => 0];
        }

        $records = array_values(array_filter(
            $response['data']['records'] ?? [],
            fn ($r) => is_array($r) && is_numeric($r['execution_time_ms'] ?? null)
        ));

        return $this->summarize($records) + [
            'error' => null,
            'total' => (int) ($response['data']['total'] ?? count($records)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array<string, mixed>
     */
    public function summarize(array $records): array
    {
        $durations = array_map(fn ($r) => (float) $r['execution_time_ms'], $records);
        sort($durations);
        $count = count($durations);
        $failed = count(array_filter($records, fn ($r) => (int) ($r['status'] ?? 0) >= 500));

        $satisfied = count(array_filter($durations, fn ($ms) => $ms <= self::APDEX_MS));
        $tolerating = count(array_filter($durations, fn ($ms) => $ms > self::APDEX_MS && $ms <= 4 * self::APDEX_MS));

        $hours = array_fill(0, 24, []);
        $groups = [];
        $slowQueries = [];

        foreach ($records as $record) {
            $ms = (float) $record['execution_time_ms'];
            $name = $this->name($record);
            $groups[$name][] = $record;

            $hour = substr((string) ($record['timestamp'] ?? ''), 11, 2);
            if (ctype_digit($hour)) {
                $hours[(int) $hour][] = $ms;
            }

            foreach ($record['queries']['slow_queries'] ?? [] as $query) {
                // Bindings are left out on purpose: they can hold personal data.
                $slowQueries[] = [
                    'sql' => (string) ($query['sql'] ?? ''),
                    'ms' => (float) ($query['time_ms'] ?? 0),
                    'name' => $name,
                ];
            }
        }

        $transactions = [];
        foreach ($groups as $name => $items) {
            $times = array_map(fn ($r) => (float) $r['execution_time_ms'], $items);
            sort($times);
            $transactions[] = [
                'name' => $name,
                'count' => count($items),
                'avg' => (int) round(array_sum($times) / count($times)),
                'p95' => $this->percentile($times, 95),
                'max' => (int) round(end($times)),
                'failed' => count(array_filter($items, fn ($r) => (int) ($r['status'] ?? 0) >= 500)),
                'queries' => (int) round(array_sum(array_map(fn ($r) => (int) ($r['queries']['query_count'] ?? 0), $items)) / count($items)),
                'total_ms' => array_sum($times),
            ];
        }

        // Where the server spends its time: often and slow both count.
        usort($transactions, fn ($a, $b) => $b['total_ms'] <=> $a['total_ms']);
        usort($slowQueries, fn ($a, $b) => $b['ms'] <=> $a['ms']);

        $slowest = $records;
        usort($slowest, fn ($a, $b) => $b['execution_time_ms'] <=> $a['execution_time_ms']);

        return [
            'count' => $count,
            'avg' => $count ? (int) round(array_sum($durations) / $count) : null,
            'p50' => $this->percentile($durations, 50),
            'p95' => $this->percentile($durations, 95),
            'failed' => $failed,
            'failure_rate' => $count ? round($failed * 100 / $count, 2) : null,
            'apdex' => $count ? round(($satisfied + $tolerating / 2) / $count, 2) : null,
            'hours' => array_map(fn (array $times, int $hour) => [
                'label' => sprintf('%02d:00', $hour),
                'requests' => count($times),
                'avg' => $times ? (int) round(array_sum($times) / count($times)) : null,
            ], $hours, array_keys($hours)),
            'transactions' => array_slice($transactions, 0, 25),
            'slowest' => array_map(fn ($r) => [
                'name' => $this->name($r),
                'ms' => (int) round((float) $r['execution_time_ms']),
                'status' => $r['status'] ?? null,
                'at' => substr((string) ($r['timestamp'] ?? ''), 11, 8),
                'queries' => $r['queries']['query_count'] ?? null,
            ], array_slice($slowest, 0, 10)),
            'slow_queries' => array_slice($slowQueries, 0, 10),
        ];
    }

    /** @param  list<float>  $sorted */
    protected function percentile(array $sorted, int $p): ?int
    {
        return $sorted ? (int) round($sorted[(int) max(0, ceil(count($sorted) * $p / 100) - 1)]) : null;
    }

    /** The route name, or the path with its ids folded together. */
    protected function name(array $record): string
    {
        $method = $record['method'] ?? 'GET';

        if (! empty($record['route'])) {
            return $method.' '.$record['route'];
        }

        $path = (string) parse_url((string) ($record['url'] ?? ''), PHP_URL_PATH);

        return $method.' '.(preg_replace('#/(\d+|[0-9a-f]{8}-[0-9a-f-]{27,})(?=/|$)#i', '/{id}', $path) ?: '/');
    }
}
