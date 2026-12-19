<?php

return [

    'config_path' => env('HUB_SYSTEMS_CONFIG', 'systems.json'),

    'poll_interval' => (int) env('HUB_POLL_INTERVAL', 60),

    'http_timeout' => (int) env('HUB_HTTP_TIMEOUT', 12),

    'cache_ttl' => (int) env('HUB_CACHE_TTL', 55),

    'clear_token' => env('HUB_CLEAR_TOKEN', env('MONITOR_CLEAR_TOKEN', '')),

    'license_key_path' => env('HUB_LICENSE_KEY_PATH', storage_path('app/private/license-signing.key')),

    'poll_defaults' => [
        'interval_sec' => (int) env('HUB_POLL_INTERVAL', 60),
        'timeout_sec' => (int) env('HUB_HTTP_TIMEOUT', 12),
        'overview_path' => '/monitor/api/overview',
        'status_path' => '/monitor/api/status',
        'alerts_path' => '/monitor/api/alerts',
        'laravel_logs_path' => '/monitor/api/laravel-logs',
        'laravel_log_files_path' => '/monitor/api/laravel-log-files',
        'clear_logs_path' => '/monitor/api/clear-logs',
        'license_status_path' => '/api/license/status',
    ],

    /*
    |--------------------------------------------------------------------------
    | Known project templates (same codebase, many URLs/instances)
    |--------------------------------------------------------------------------
    */
    'project_templates' => [
        'shipping' => ['name' => 'Shipping ERP (قديم)', 'color' => '#38bdf8'],
        'shipping-erp' => ['name' => 'Shipping ERP', 'color' => '#0f766e'],
        'vinstack-lite' => ['name' => 'VinStack Lite', 'color' => '#34d399'],
        'wa-queue' => ['name' => 'WA Queue', 'color' => '#fbbf24'],
        'copart' => ['name' => 'Copart', 'color' => '#f472b6'],
        'carsale' => ['name' => 'Car Sale', 'color' => '#a78bfa'],
        'pos' => ['name' => 'POS', 'color' => '#fb923c'],
    ],

];
