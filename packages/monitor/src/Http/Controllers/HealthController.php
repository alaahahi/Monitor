<?php

namespace MonitorHub\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        $total = @disk_total_space(base_path()) ?: null;
        $free = @disk_free_space(base_path());

        return response()->json(['health' => [
            'disk_used_percent' => $total && $free !== false ? (int) round(100 - $free / $total * 100) : null,
            'disk_free' => $free !== false ? round($free / 1073741824, 1).' GB' : null,
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'commit' => $this->commit(),
            // A broken cache store must not take the whole health report down.
            'scheduler_last_run' => rescue(fn () => Cache::get('monitor:heartbeat'), null, false),
            'last_backup' => $this->lastBackup(),
        ]]);
    }

    private function commit(): ?string
    {
        $head = base_path('.git/HEAD');
        if (! is_file($head)) {
            return null;
        }

        $value = trim((string) file_get_contents($head));
        if (str_starts_with($value, 'ref: ')) {
            $ref = base_path('.git/'.substr($value, 5));
            $value = is_file($ref) ? trim((string) file_get_contents($ref)) : '';
        }

        return $value === '' ? null : substr($value, 0, 8);
    }

    private function lastBackup(): ?string
    {
        $path = (string) config('monitor.backup_path');
        if ($path === '') {
            return null;
        }

        $files = array_filter(glob(is_dir($path) ? rtrim($path, '/\\').'/*' : $path) ?: [], 'is_file');

        return $files === [] ? null : date('Y-m-d H:i', max(array_map('filemtime', $files)));
    }
}
