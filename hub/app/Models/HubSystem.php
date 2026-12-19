<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HubSystem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'project_key',
        'name',
        'base_url',
        'enabled',
        'poll_interval_sec',
        'timeout_sec',
        'tags',
        'color',
        'notes',
        'last_ok_at',
        'last_error',
        'failure_streak',
        'down_since',
        'last_checked_at',
        'errors_cursor',
        'ssl_expires_at',
        'ssl_checked_at',
        'health',
        'activation_cycle',
        'activation_block',
        'activated_until',
        'activation_delivered_at',
        'activation_error',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'tags' => 'array',
            'poll_interval_sec' => 'integer',
            'timeout_sec' => 'integer',
            'last_ok_at' => 'datetime',
            'failure_streak' => 'integer',
            'down_since' => 'datetime',
            'last_checked_at' => 'datetime',
            'errors_cursor' => 'array',
            'ssl_expires_at' => 'datetime',
            'ssl_checked_at' => 'datetime',
            'health' => 'array',
            'activated_until' => 'date',
            'activation_block' => 'boolean',
            'activation_delivered_at' => 'datetime',
        ];
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(HubLicense::class, 'hub_system_id');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(HubCheck::class, 'hub_system_id');
    }

    public function normalizedBaseUrl(): string
    {
        return rtrim((string) $this->base_url, '/');
    }

    /**
     * Shape expected by MonitorPoller.
     *
     * @return array<string, mixed>
     */
    public function toPollArray(): array
    {
        $defaults = config('systems.poll_defaults', []);

        return [
            'id' => $this->slug,
            'db_id' => $this->id,
            'project_key' => $this->project_key,
            'name' => $this->name,
            'base_url' => $this->normalizedBaseUrl(),
            'enabled' => $this->enabled,
            'poll_interval_sec' => $this->poll_interval_sec,
            'timeout_sec' => $this->timeout_sec,
            'tags' => $this->tags ?? [],
            'color' => $this->color ?: '#38bdf8',
            'notes' => $this->notes,
            'paths' => [
                'overview' => $defaults['overview_path'] ?? '/monitor/api/overview',
                'status' => $defaults['status_path'] ?? '/monitor/api/status',
                'alerts' => $defaults['alerts_path'] ?? '/monitor/api/alerts',
                'laravel_logs' => $defaults['laravel_logs_path'] ?? '/monitor/api/laravel-logs',
                'laravel_log_files' => $defaults['laravel_log_files_path'] ?? '/monitor/api/laravel-log-files',
                'clear_logs' => $defaults['clear_logs_path'] ?? '/monitor/api/clear-logs',
                'license_status' => $defaults['license_status_path'] ?? '/api/license/status',
                'license_activate' => '/api/license/activate',
                'health' => '/monitor/api/health',
            ],
        ];
    }
}
