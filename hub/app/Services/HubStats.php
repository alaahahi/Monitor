<?php

namespace App\Services;

use App\Models\HubCheck;
use Illuminate\Support\Carbon;

/** Time series built from the history the scheduled poll stores. */
class HubStats
{
    public const RANGES = ['24h' => '24 ساعة', '7d' => '7 أيام', '30d' => '30 يوم'];

    public static function range(?string $range): string
    {
        return isset(self::RANGES[$range]) ? $range : '24h';
    }

    /**
     * One row per hour (24h) or per day, oldest first. A value is null when nothing was recorded.
     *
     * @return list<array{label: string, checks: int, uptime: ?float, latency: ?int, requests: ?int, exceptions: ?int}>
     */
    public function series(string $range, ?int $systemId = null): array
    {
        $hourly = $range === '24h';
        $steps = $hourly ? 24 : ($range === '7d' ? 7 : 30);
        $start = $hourly ? now()->startOfHour()->subHours($steps - 1) : now()->startOfDay()->subDays($steps - 1);
        $length = $hourly ? 13 : 10;

        $rows = HubCheck::query()
            ->when($systemId, fn ($q) => $q->where('hub_system_id', $systemId))
            ->where('checked_at', '>=', $start)
            ->selectRaw("substr(checked_at, 1, {$length}) as bucket, hub_system_id,
                count(*) as checks,
                sum(case when ok then 1 else 0 end) as up,
                sum(case when ok then latency_ms end) as latency_sum,
                count(case when ok then latency_ms end) as latency_count,
                max(json_extract(summary, '$.requests')) as requests,
                max(json_extract(summary, '$.exceptions')) as exceptions")
            ->groupByRaw("substr(checked_at, 1, {$length}), hub_system_id")
            ->orderBy('bucket')
            ->toBase()
            ->get()
            ->groupBy('bucket');

        $previous = [];
        $series = [];

        for ($i = 0; $i < $steps; $i++) {
            $at = $hourly ? $start->copy()->addHours($i) : $start->copy()->addDays($i);
            $bucket = $rows->get($at->format($hourly ? 'Y-m-d H' : 'Y-m-d'), collect());
            $checks = (int) $bucket->sum('checks');
            $latencyCount = (int) $bucket->sum('latency_count');

            $series[] = [
                'label' => $at->format($hourly ? 'H:00' : 'm/d'),
                'checks' => $checks,
                'uptime' => $checks ? round($bucket->sum('up') * 100 / $checks, 1) : null,
                'latency' => $latencyCount ? (int) round($bucket->sum('latency_sum') / $latencyCount) : null,
                'requests' => $this->counter($bucket, 'requests', $at, $hourly, $previous),
                'exceptions' => $this->counter($bucket, 'exceptions', $at, $hourly, $previous),
            ];
        }

        return $series;
    }

    /**
     * Sites report "so far today". A day is its highest value; an hour is the growth since the
     * previous reading of the same day.
     *
     * @param  array<string, array{0: string, 1: int}>  $previous
     */
    protected function counter($bucket, string $field, Carbon $at, bool $hourly, array &$previous): ?int
    {
        $total = null;

        foreach ($bucket as $row) {
            if ($row->{$field} === null) {
                continue;
            }

            $value = (int) $row->{$field};

            if (! $hourly) {
                $total += $value;

                continue;
            }

            $key = $field.':'.$row->hub_system_id;
            $day = $at->toDateString();

            if (isset($previous[$key])) {
                [$lastDay, $last] = $previous[$key];
                $total += $lastDay === $day && $value >= $last ? $value - $last : $value;
            }

            $previous[$key] = [$day, $value];
        }

        return $total;
    }

    /**
     * Runs of failed checks, newest first.
     *
     * @return list<array{from: Carbon, to: ?Carbon, error: ?string}>
     */
    public function outages(int $systemId, string $range): array
    {
        $since = now()->subDays($range === '24h' ? 1 : ($range === '7d' ? 7 : 30));
        $outages = [];
        $open = null;

        foreach (HubCheck::query()->where('hub_system_id', $systemId)->where('checked_at', '>=', $since)
            ->orderBy('checked_at')->orderBy('id')->select(['ok', 'error', 'checked_at'])->cursor() as $check) {
            if (! $check->ok) {
                $open ??= ['from' => $check->checked_at, 'to' => null, 'error' => $check->error];
            } elseif ($open) {
                $outages[] = ['to' => $check->checked_at] + $open;
                $open = null;
            }
        }

        if ($open) {
            $outages[] = $open;
        }

        return array_slice(array_reverse($outages), 0, 10);
    }

    /** @return array<int, int> average response time of the last day, keyed by system id */
    public function latencyBySystem(): array
    {
        return HubCheck::query()
            ->where('checked_at', '>=', now()->subDay())
            ->where('ok', true)
            ->selectRaw('hub_system_id, avg(latency_ms) as latency')
            ->groupBy('hub_system_id')
            ->toBase()
            ->pluck('latency', 'hub_system_id')
            ->map(fn ($v) => (int) round((float) $v))
            ->all();
    }
}
