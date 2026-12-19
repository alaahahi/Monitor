<?php

namespace App\Services;

use App\Models\HubCheck;
use App\Models\HubError;
use App\Models\HubSystem;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The scheduled poll: checks due systems, stores history, groups errors and notifies. */
class MonitorRunner
{
    public const FAILURES_BEFORE_ALERT = 2;

    public function __construct(
        protected MonitorPoller $poller,
        protected ErrorGrouper $grouper,
        protected TelegramNotifier $telegram,
        protected SslChecker $ssl,
        protected ServerActivation $activation
    ) {}

    /** @return array{checked: int, offline: int} */
    public function run(bool $all = false): array
    {
        $systems = HubSystem::query()->where('enabled', true)->get()
            ->filter(fn (HubSystem $s) => $all
                || $s->last_checked_at === null
                // 5s of slack so a 60s interval is not skipped by a slightly early cron.
                || $s->last_checked_at->lte(now()->subSeconds(max(0, $s->poll_interval_sec - 5))))
            ->values();

        Cache::forever('hub:last_poll_at', now()->toIso8601String());

        if ($systems->isEmpty()) {
            return ['checked' => 0, 'offline' => 0];
        }

        $configs = $systems->mapWithKeys(fn (HubSystem $s) => [$s->slug => $s->toPollArray()])->all();
        $results = $this->poller->pollMany(array_values($configs));
        $extra = $this->fetchErrorsAndHealth($configs, $results);
        $offline = 0;

        foreach ($systems as $system) {
            try {
                $result = $results[$system->slug];
                $offline += $result['ok'] ? 0 : 1;
                $this->apply($system, $result, $extra);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return ['checked' => $systems->count(), 'offline' => $offline];
    }

    /** @return array<string, mixed> */
    protected function fetchErrorsAndHealth(array $configs, array $results): array
    {
        $online = array_filter($configs, fn ($c) => $results[$c['id']]['ok'] ?? false);
        if ($online === []) {
            return [];
        }

        return Http::pool(function (Pool $pool) use ($online) {
            foreach ($online as $config) {
                $base = $config['base_url'];
                $timeout = (int) ($config['timeout_sec'] ?: 12);
                $pool->as($config['id'].':errors')->timeout($timeout)->acceptJson()
                    ->get($base.$config['paths']['laravel_logs'], ['level' => 'ERROR', 'per_page' => 100, 'limit' => 100]);
                $pool->as($config['id'].':health')->timeout($timeout)->acceptJson()
                    ->get($base.$config['paths']['health']);
            }
        });
    }

    protected function apply(HubSystem $system, array $result, array $extra): void
    {
        $ok = (bool) $result['ok'];
        $summary = $result['metrics']['summary'] ?? [];

        HubCheck::create([
            'hub_system_id' => $system->id,
            'ok' => $ok,
            'http_status' => $result['http_status'],
            'latency_ms' => $result['latency_ms'],
            'error' => $ok ? null : $result['error'],
            'summary' => $ok ? [
                'requests' => $summary['total_requests'] ?? null,
                'avg_ms' => $summary['avg_response_ms'] ?? null,
                'exceptions' => $summary['exceptions_count'] ?? null,
                'queue_failed' => $summary['queue_failed_count'] ?? null,
                'memory' => $result['status']['memory'] ?? null,
            ] : null,
            'checked_at' => now(),
        ]);

        $system->forceFill([
            'last_checked_at' => now(),
            'failure_streak' => $ok ? 0 : $system->failure_streak + 1,
        ]);

        $this->notifyAvailability($system, $result);
        $system->save();

        $this->checkSsl($system);

        if (! $ok) {
            return;
        }

        // A date saved while the site was unreachable is sent once it answers again.
        if (ServerActivation::pending($system)) {
            $this->activation->deliver($system);
        }

        $health = $extra[$system->slug.':health'] ?? null;
        if ($health instanceof Response && $health->successful() && is_array($health->json('health'))) {
            $system->forceFill(['health' => $health->json('health')])->save();
        }

        $errors = $extra[$system->slug.':errors'] ?? null;
        if ($errors instanceof Response && $errors->successful() && is_array($errors->json('entries'))) {
            $this->notifyErrors($system, $this->grouper->ingest($system, $errors->json('entries')));
        }
    }

    protected function notifyAvailability(HubSystem $system, array $result): void
    {
        if (! $result['ok']) {
            if ($system->failure_streak >= self::FAILURES_BEFORE_ALERT) {
                $system->down_since ??= now();
                $this->telegram->once(
                    "down:{$system->id}:{$system->down_since->timestamp}",
                    "🔴 {$system->name} متوقف\n{$system->base_url}\n".Redactor::clean((string) $result['error'])
                );
            }

            return;
        }

        if ($system->down_since !== null) {
            if ($this->telegram->wasSent("down:{$system->id}:{$system->down_since->timestamp}")) {
                $minutes = (int) $system->down_since->diffInMinutes(now());
                $this->telegram->send("🟢 {$system->name} رجع يعمل بعد {$minutes} دقيقة");
            }
            $system->down_since = null;
        }
    }

    /** @param  list<HubError>  $groups */
    protected function notifyErrors(HubSystem $system, array $groups): void
    {
        if ($groups === []) {
            return;
        }

        $lines = array_map(fn (HubError $e) => '• '.mb_substr($e->message, 0, 200), array_slice($groups, 0, 5));
        $more = count($groups) > 5 ? "\n… و ".(count($groups) - 5).' غيرها' : '';

        $this->telegram->send("⚠️ أخطاء جديدة في {$system->name} (".count($groups).")\n".implode("\n", $lines).$more);
    }

    protected function checkSsl(HubSystem $system): void
    {
        if ($system->ssl_checked_at !== null && $system->ssl_checked_at->gt(now()->subHours(12))) {
            return;
        }

        $system->forceFill([
            'ssl_expires_at' => $this->ssl->expiresAt($system->base_url),
            'ssl_checked_at' => now(),
        ])->save();
    }
}
