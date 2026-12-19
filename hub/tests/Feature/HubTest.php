<?php

namespace Tests\Feature;

use App\Models\HubError;
use App\Models\HubLicense;
use App\Models\HubSystem;
use App\Services\ErrorGrouper;
use App\Services\LicenseIssuer;
use App\Services\MonitorRunner;
use App\Services\Redactor;
use App\Services\ReminderService;
use App\Services\ServerActivation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HubTest extends TestCase
{
    use RefreshDatabase;

    private bool $down = false;

    /** @var list<array<string, mixed>> */
    private array $entries = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram' => ['bot_token' => 'test', 'chat_id' => '1']]);
        Http::preventStrayRequests();
    }

    private function fakeRemote(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();

            return match (true) {
                str_contains($url, 'api.telegram.org') => Http::response(['ok' => true]),
                $this->down => Http::response('', 500),
                str_contains($url, '/monitor/api/overview') => Http::response([
                    'project' => 'Demo', 'status' => ['memory' => '20MB'],
                    'metrics' => ['summary' => ['total_requests' => 5]], 'alerts' => [],
                ]),
                str_contains($url, '/laravel-log-files') => Http::response(['files' => []]),
                str_contains($url, '/laravel-logs') => Http::response(['entries' => $this->entries, 'total' => count($this->entries)]),
                str_contains($url, '/health') => Http::response(['health' => ['disk_used_percent' => 40]]),
                default => Http::response([], 404),
            };
        });
    }

    private function system(): HubSystem
    {
        return HubSystem::create([
            'slug' => 'demo', 'project_key' => 'demo', 'name' => 'Demo',
            'base_url' => 'http://demo.test', 'enabled' => true,
        ]);
    }

    private function entry(string $time, string $message): array
    {
        return ['timestamp' => $time, 'level' => 'ERROR', 'message' => $message, 'raw' => "[{$time}] local.ERROR: {$message}"];
    }

    private function telegramCount(string $needle): int
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), 'telegram')
            && str_contains((string) $r['text'], $needle))->count();
    }

    public function test_down_is_reported_once_after_two_failures_and_recovery_follows(): void
    {
        $this->fakeRemote();
        $system = $this->system();
        $runner = app(MonitorRunner::class);

        $this->down = true;
        $runner->run(all: true);
        $this->assertSame(0, $this->telegramCount('متوقف'));
        $runner->run(all: true);
        $runner->run(all: true);
        $this->assertSame(1, $this->telegramCount('متوقف'));

        $this->down = false;
        $runner->run(all: true);
        $this->assertSame(1, $this->telegramCount('رجع يعمل'));
        $this->assertNull($system->refresh()->down_since);
        $this->assertSame(4, $system->checks()->count());
        $this->assertSame(40, $system->health['disk_used_percent']);
    }

    public function test_errors_are_grouped_counted_once_and_announced_only_when_new(): void
    {
        $this->fakeRemote();
        $this->system();
        $runner = app(MonitorRunner::class);
        $this->entries = [$this->entry('2026-12-19 10:00:00', 'Order 15 failed')];

        $runner->run(all: true);
        $runner->run(all: true);
        $this->assertSame(1, HubError::sole()->occurrences);
        $this->assertSame(0, $this->telegramCount('أخطاء جديدة'), 'history import is silent');

        $this->entries[] = $this->entry('2026-12-19 10:01:00', 'Order 99 failed');
        $this->entries[] = $this->entry('2026-12-19 10:01:00', 'Disk is full');
        $runner->run(all: true);
        $this->assertSame(2, HubError::count());
        $this->assertSame(2, HubError::where('message', 'Order 15 failed')->sole()->occurrences);
        $this->assertSame(1, $this->telegramCount('Disk is full'));
    }

    public function test_resolved_error_is_reopened_when_it_returns(): void
    {
        $system = $this->system();
        $grouper = app(ErrorGrouper::class);
        $grouper->ingest($system, [$this->entry('2026-12-19 10:00:00', 'Boom')]);
        HubError::sole()->update(['resolved_at' => now()]);

        $fresh = $grouper->ingest($system, [$this->entry('2026-12-19 11:00:00', 'Boom')]);

        $this->assertCount(1, $fresh);
        $this->assertNull(HubError::sole()->resolved_at);
    }

    public function test_secrets_are_masked(): void
    {
        $text = Redactor::clean('password=hunter2 Authorization: Bearer abcdefgh12345 mysql://root:pw99@db/x "token":"abc123"');

        foreach (['hunter2', 'abcdefgh12345', 'pw99', 'abc123'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_renewal_reminder_is_sent_once(): void
    {
        $this->fakeRemote();
        HubLicense::create(['hub_system_id' => $this->system()->id, 'customer_name' => 'Ali', 'renews_at' => now()->addDays(5)]);

        $this->assertSame(1, app(ReminderService::class)->run());
        $this->assertSame(0, app(ReminderService::class)->run());
    }

    public function test_every_page_renders_with_data(): void
    {
        $this->fakeRemote();
        $this->entries = [$this->entry('2026-12-19 10:00:00', 'Visible failure')];
        config(['systems.license_key_path' => storage_path('framework/testing/none.key')]);
        $system = $this->system();
        $license = HubLicense::create(['hub_system_id' => $system->id, 'customer_name' => 'Ali', 'renews_at' => now()->addDays(5)]);
        app(MonitorRunner::class)->run(all: true);

        foreach ([
            '/', '/?refresh=1', '/servers', '/errors', '/alerts', '/logs', '/logs?system=all', '/logs?system=demo&date=2026-12-19',
            '/activations', '/activations?tab=customers', '/settings', '/manage/systems', '/manage/systems/create',
            "/manage/systems/{$system->id}/edit", '/licenses/create', "/licenses/{$license->id}/edit",
            '/systems/demo', '/systems/demo?tab=logs', '/systems/demo?tab=license', '/systems/demo?tab=alerts',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/errors')->assertSee('Visible failure');
        $this->get('/logs?system=all')->assertSee('Visible failure');
    }

    public function test_issued_key_is_delivered_and_accepted_by_the_agent_package(): void
    {
        $keyPath = storage_path('framework/testing/signing.key');
        $installed = storage_path('framework/testing/installed.key');
        @unlink($keyPath);
        @unlink($installed);
        config(['systems.license_key_path' => $keyPath]);
        $issuer = app(LicenseIssuer::class);
        $public = $issuer->generateKeys();

        $license = HubLicense::create([
            'hub_system_id' => $this->system()->id, 'customer_name' => 'Ali',
            'renews_at' => now()->addMonth(), 'domain' => parse_url(url('/'), PHP_URL_HOST),
        ]);

        // Run the real agent routes inside this app, as the licensed system would.
        config([
            'monitor.license.public_key' => $public,
            'monitor.license.path' => $installed,
            'monitor.license.install_id_path' => storage_path('framework/testing/install-id'),
            'monitor.enabled' => false,
        ]);
        $this->app->register(\MonitorHub\Agent\Providers\MonitorServiceProvider::class);

        $first = $issuer->issue($license);
        $this->postJson('/api/license/activate', ['license_key' => $first])->assertOk();
        $this->getJson('/api/license/status')->assertOk()->assertJsonPath('license.valid', true);

        $second = $issuer->renew($license, 12);
        $this->postJson('/api/license/activate', ['license_key' => $second])->assertOk();
        $this->assertGreaterThan(360, $this->getJson('/api/license/status')->json('license.days_remaining'));

        // Old, tampered and foreign-domain keys are refused.
        $this->postJson('/api/license/activate', ['license_key' => $first])->assertStatus(400);
        $this->postJson('/api/license/activate', ['license_key' => substr($second, 0, -4).'AAAA'])->assertStatus(400);
        $license->update(['domain' => 'other.example']);
        $this->postJson('/api/license/activate', ['license_key' => $issuer->issue($license)])->assertStatus(400);

        foreach (['overview', 'status', 'laravel-logs', 'laravel-log-files', 'alerts', 'metrics', 'dates', 'logs'] as $endpoint) {
            $this->getJson('/monitor/api/'.$endpoint)->assertOk();
        }
        $this->get('/monitor/dashboard')->assertOk();
        $this->getJson('/monitor/api/health')->assertOk()->assertJsonStructure(['health' => ['disk_used_percent', 'php']]);

        @unlink($keyPath);
        @unlink($installed);
        @unlink(storage_path('framework/testing/install-id'));
    }

    public function test_server_activation_is_pushed_and_the_site_shows_a_popup_after_it_ends(): void
    {
        $keyPath = storage_path('framework/testing/activation-signing.key');
        $stored = storage_path('framework/testing/activation.key');
        @unlink($keyPath);
        @unlink($stored);
        config(['systems.license_key_path' => $keyPath]);
        $public = app(LicenseIssuer::class)->generateKeys();

        config([
            'monitor.activation.public_key' => $public,
            'monitor.activation.path' => $stored,
            'monitor.enabled' => false,
        ]);
        // In a real app the HTTP kernel exists before providers boot; keep that order here.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $this->app->register(\MonitorHub\Agent\Providers\MonitorServiceProvider::class);
        Route::middleware('web')->get('/site-page', fn () => response('<html><body>hi</body></html>'));

        $system = $this->system();
        $system->update(['base_url' => rtrim(url('/'), '/')]);
        $service = app(ServerActivation::class);
        $send = fn () => $this->postJson('/monitor/api/activation', ['token' => $service->token($system)]);

        $this->get('/site-page')->assertDontSee('monitor-activation', false);

        $service->set($system, 'monthly', now()->addDays(3)->toDateString());
        $send()->assertOk();
        $this->get('/site-page')->assertDontSee('monitor-activation', false);

        $this->travel(5)->days();
        $this->get('/site-page')->assertSee('monitor-activation', false);

        $service->renew($system);
        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $system->activated_until->toDateString());
        $send()->assertOk();
        $this->get('/site-page')->assertDontSee('monitor-activation', false);

        // An ended date only warns; closing and opening are manual and survive renewals.
        $ran = 0;
        Route::middleware('web')->get('/action', function () use (&$ran) { $ran++; return 'done'; });
        Route::middleware('api')->get('/api/thing', fn () => ['ok' => true]);
        $service->set($system, 'monthly', now()->subDay()->toDateString());
        $send()->assertOk();
        $this->get('/action')->assertOk();

        $service->close($system, true);
        $send()->assertOk();
        $this->get('/action')->assertStatus(403)->assertSee('monitor-locked', false);
        $this->getJson('/api/thing')->assertStatus(403);
        $service->renew($system);
        $send()->assertOk();
        $this->get('/action')->assertStatus(403);
        $this->assertSame(1, $ran);

        $service->close($system, false);
        $send()->assertOk();
        $this->get('/action')->assertOk();
        $this->getJson('/api/thing')->assertOk();

        // A software license signature must not pass as a server activation.
        $foreign = app(LicenseIssuer::class)->sign('MH1', ['domain' => parse_url(url('/'), PHP_URL_HOST), 'issued_at' => now()->toIso8601String()]);
        $this->postJson('/monitor/api/activation', ['token' => $foreign])->assertStatus(400);

        @unlink($keyPath);
        @unlink($stored);
    }
}
