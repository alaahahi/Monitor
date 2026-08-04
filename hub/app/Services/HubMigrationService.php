<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class HubMigrationService
{
    /**
     * @return array{ran: list<array{name: string, batch: int|null}>, pending: list<string>, connection: string, database: string|null}
     */
    public function status(): array
    {
        $ran = [];
        try {
            $rows = DB::table('migrations')->orderBy('id')->get();
            foreach ($rows as $row) {
                $ran[] = [
                    'name' => (string) $row->migration,
                    'batch' => isset($row->batch) ? (int) $row->batch : null,
                ];
            }
        } catch (Throwable) {
            // migrations table may not exist yet
        }

        $ranNames = array_column($ran, 'name');
        $pending = [];

        $path = database_path('migrations');
        if (File::isDirectory($path)) {
            foreach (File::files($path) as $file) {
                $name = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                if (! in_array($name, $ranNames, true)) {
                    $pending[] = $name;
                }
            }
        }

        sort($pending);

        return [
            'ran' => $ran,
            'pending' => $pending,
            'connection' => (string) config('database.default'),
            'database' => $this->databaseLabel(),
        ];
    }

    /**
     * @return array{ok: bool, output: string, error: string|null}
     */
    public function migrate(bool $fresh = false, bool $seed = false): array
    {
        try {
            if ($fresh) {
                $params = ['--force' => true];
                if ($seed) {
                    $params['--seed'] = true;
                }
                Artisan::call('migrate:fresh', $params);
            } else {
                Artisan::call('migrate', ['--force' => true]);
            }

            return [
                'ok' => true,
                'output' => trim(Artisan::output()) ?: 'Done.',
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'output' => trim(Artisan::output()),
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function databaseLabel(): ?string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}", []);

        if (($config['driver'] ?? null) === 'sqlite') {
            return $config['database'] ?? 'sqlite';
        }

        return $config['database'] ?? null;
    }
}
