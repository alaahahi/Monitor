<?php

namespace MonitorHub\Agent\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use MonitorHub\Agent\Console\ActivateLicenseCommand;
use MonitorHub\Agent\Console\CleanMonitorLogsCommand;
use MonitorHub\Agent\Http\Controllers\ActivationController;
use MonitorHub\Agent\Http\Controllers\HealthController;
use MonitorHub\Agent\Http\Controllers\LicenseController;
use MonitorHub\Agent\Http\Middleware\ActivationPopup;
use MonitorHub\Agent\Http\Middleware\EnsureLicensed;
use MonitorHub\Agent\Http\Middleware\MonitorAdmin;
use MonitorHub\Agent\Http\Middleware\MonitorRequests;
use MonitorHub\Agent\Listeners\MonitorQueueListener;
use MonitorHub\Agent\Listeners\MonitorScheduleListener;
use MonitorHub\Agent\Services\AlertEvaluator;
use MonitorHub\Agent\Services\DbStatusService;
use MonitorHub\Agent\Services\ExceptionMonitor;
use MonitorHub\Agent\Services\JsonLineWriter;
use MonitorHub\Agent\Services\LaravelLogReader;
use MonitorHub\Agent\Services\LogReader;
use MonitorHub\Agent\Services\LogRetentionService;
use MonitorHub\Agent\Services\MetricsAggregator;
use MonitorHub\Agent\Services\QueryStatsCollector;
use MonitorHub\Agent\Support\MonitorContext;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class MonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/monitor.php', 'monitor');

        $this->app->scoped(MonitorContext::class);
        $this->app->scoped(QueryStatsCollector::class);
        $this->app->singleton(JsonLineWriter::class);
        $this->app->singleton(DbStatusService::class);
        $this->app->singleton(AlertEvaluator::class);
        $this->app->singleton(LogReader::class);
        $this->app->singleton(LaravelLogReader::class);
        $this->app->singleton(MetricsAggregator::class);
        $this->app->singleton(LogRetentionService::class);
        $this->app->singleton(ExceptionMonitor::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/monitor.php' => config_path('monitor.php'),
        ], 'monitor-config');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'monitor-agent');

        $this->registerRoutes();
        $this->registerMiddleware();
        $this->registerQueryListener();
        $this->registerQueueListeners();
        $this->registerConsoleListeners();
        $this->registerRetentionCleanup();
        $this->registerExceptionReporting();
        $this->registerHealth();
        $this->registerLicense();
        $this->registerActivation();

        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanMonitorLogsCommand::class,
                ActivateLicenseCommand::class,
            ]);
        }
    }

    protected function registerExceptionReporting(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);

        if (method_exists($handler, 'reportable')) {
            $handler->reportable(function (\Throwable $e) {
                $this->app->make(ExceptionMonitor::class)->log($e);
            });
        }
    }

    protected function registerHealth(): void
    {
        Route::middleware(config('monitor.api_middleware', []))
            ->get('/monitor/api/health', HealthController::class)
            ->name('monitor.api.health');

        // Heartbeat: tells the Hub whether the server cron still runs.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->call(fn () => Cache::forever('monitor:heartbeat', now()->toIso8601String()))
                ->everyMinute()
                ->name('monitor-heartbeat');
        });
    }

    protected function registerLicense(): void
    {
        $this->app['router']->aliasMiddleware('monitor.license', EnsureLicensed::class);

        // Not registered without a key, so projects with their own license routes keep them.
        if (! config('monitor.license.public_key')) {
            return;
        }

        Route::prefix('api/license')->group(function () {
            Route::get('/status', [LicenseController::class, 'status'])->name('monitor.license.status');
            // No auth needed: only a key signed by the Hub is accepted.
            Route::post('/activate', [LicenseController::class, 'activate'])
                ->middleware(ThrottleRequests::class.':10,1')
                ->name('monitor.license.activate');
        });
    }

    protected function registerActivation(): void
    {
        if (! config('monitor.activation.public_key')) {
            return;
        }

        $this->app['router']->pushMiddlewareToGroup('web', ActivationPopup::class);
        $this->app['router']->pushMiddlewareToGroup('api', ActivationPopup::class);

        // No auth needed: only a date signed by the Hub is accepted.
        Route::post('/monitor/api/activation', ActivationController::class)
            ->middleware(ThrottleRequests::class.':20,1')
            ->name('monitor.api.activation');
    }

    protected function registerRoutes(): void
    {
        $apiMiddleware = config('monitor.api_middleware', []);
        $statusMiddleware = config('monitor.status_middleware', []);
        $dashboardMiddleware = config('monitor.dashboard_middleware', []);

        Route::middleware($apiMiddleware)
            ->prefix('monitor/api')
            ->group(function () {
                Route::get('/status', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'status'])
                    ->name('monitor.api.status');
                Route::get('/metrics', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'metrics'])
                    ->name('monitor.api.metrics');
                Route::get('/alerts', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'alerts'])
                    ->name('monitor.api.alerts');
                Route::get('/logs', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'logs'])
                    ->name('monitor.api.logs');
                Route::get('/dates', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'dates'])
                    ->name('monitor.api.dates');
                Route::get('/overview', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'overview'])
                    ->name('monitor.api.overview');
                Route::get('/laravel-logs', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'laravelLogs'])
                    ->name('monitor.api.laravel-logs');
                Route::get('/laravel-log-files', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'laravelLogFiles'])
                    ->name('monitor.api.laravel-log-files');
                Route::post('/clear-logs', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'clearLogs'])
                    ->name('monitor.api.clear-logs');
            });

        Route::middleware($statusMiddleware)
            ->get('/monitor/status', [\MonitorHub\Agent\Http\Controllers\MonitorApiController::class, 'status'])
            ->name('monitor.status');

        Route::middleware($dashboardMiddleware)
            ->get('/monitor/dashboard', \MonitorHub\Agent\Http\Controllers\DashboardController::class)
            ->name('monitor.dashboard');
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app['router'];
        $router->aliasMiddleware('monitor.admin', MonitorAdmin::class);

        if (config('monitor.capture_web', true)) {
            $router->pushMiddlewareToGroup('web', MonitorRequests::class);
        }

        if (config('monitor.capture_api', true)) {
            $router->pushMiddlewareToGroup('api', MonitorRequests::class);
        }
    }

    protected function registerQueryListener(): void
    {
        DB::listen(function ($query) {
            try {
                if (!config('monitor.enabled', true)) {
                    return;
                }

                $context = app(MonitorContext::class);
                $context->dbTouched = true;

                app(QueryStatsCollector::class)->record(
                    $query->sql,
                    $query->bindings ?? [],
                    (float) $query->time
                );
            } catch (\Throwable) {
                // fail silently
            }
        });
    }

    protected function registerQueueListeners(): void
    {
        $listener = $this->app->make(MonitorQueueListener::class);
        Event::listen(JobProcessing::class, [$listener, 'handleProcessing']);
        Event::listen(JobProcessed::class, [$listener, 'handleProcessed']);
        Event::listen(JobFailed::class, [$listener, 'handleFailed']);
    }

    protected function registerConsoleListeners(): void
    {
        $listener = $this->app->make(MonitorScheduleListener::class);
        Event::listen(CommandStarting::class, [$listener, 'handleStarting']);
        Event::listen(CommandFinished::class, [$listener, 'handleFinished']);
    }

    protected function registerRetentionCleanup(): void
    {
        try {
            $cacheKey = 'monitor:last_retention_cleanup';
            if (\Illuminate\Support\Facades\Cache::get($cacheKey)) {
                return;
            }

            app(LogRetentionService::class)->clean();
            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addDay());
        } catch (\Throwable) {
            // fail silently
        }
    }
}
