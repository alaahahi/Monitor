<?php

namespace Tests\Feature;

use App\Models\HubError;
use App\Models\HubSystem;
use App\Models\User;
use App\Models\HubCheck;
use App\Services\ErrorGrouper;
use App\Services\HubStats;
use App\Services\LicenseIssuer;
use App\Services\MonitorRunner;
use App\Services\Redactor;
use App\Services\ReminderService;
use App\Services\ServerActivation;
use App\Services\TelegramNotifier;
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
    private array $records = [];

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
                str_contains($url, '/monitor/api/logs') => Http::response(['records' => $this->records, 'total' => count($this->records)]),
                default => Http::response([], 404),
            };
        });
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create());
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
        $this->system()->update(['activation_cycle' => 'monthly', 'activated_until' => now()->addDays(5)]);

        $this->assertSame(1, app(ReminderService::class)->run());
        $this->assertSame(0, app(ReminderService::class)->run());
    }

    public function test_every_page_renders_with_data(): void
    {
        $this->fakeRemote();
        $this->signIn();
        $this->entries = [$this->entry('2026-12-19 10:00:00', 'Visible failure')];
        config(['systems.license_key_path' => storage_path('framework/testing/none.key')]);
        $system = $this->system();
        app(MonitorRunner::class)->run(all: true);

        foreach ([
            '/', '/?refresh=1', '/servers', '/errors', '/alerts', '/logs', '/logs?system=all', '/logs?system=demo&date=2026-12-19',
            '/settings', '/manage/systems', '/manage/systems/create', "/manage/systems/{$system->id}/edit",
            '/systems/demo', '/systems/demo?tab=logs', '/systems/demo?tab=alerts',
            '/?range=7d', '/?range=30d', '/?range=nonsense', '/systems/demo?range=7d', '/performance', '/performance?system=demo&date=2026-12-19',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/errors')->assertSee('Visible failure');
        HubSystem::create(['slug' => 'second', 'project_key' => 'demo', 'name' => 'Second', 'base_url' => 'http://second.test', 'enabled' => true]);
        $this->get('/?refresh=1')->assertSee('مقارنة المواقع')->assertSee('exceptions');
        $this->get('/logs?system=all')->assertSee('Visible failure');
    }

    public function test_a_url_is_checked_before_the_site_is_added(): void
    {
        $this->signIn();
        Http::fake([
            'good.test/*' => Http::response(['project' => 'Good Shop', 'status' => ['database' => 'x']]),
            'bare.test/*' => Http::response('', 404),
            'other.test/*' => Http::response('<html>hello</html>'),
        ]);
        $probe = fn (string $url) => $this->postJson('/manage/systems/probe', ['base_url' => $url]);

        $probe('https://good.test/')->assertOk()->assertJson(['ok' => true, 'name' => 'Good Shop']);
        $probe('https://bare.test')->assertJson(['ok' => false]);
        $probe('https://other.test')->assertJson(['ok' => false]);
        $probe('file:///etc/passwd')->assertStatus(422);
    }

    public function test_history_turns_daily_counters_into_hourly_growth(): void
    {
        $this->travelTo('2026-12-19 12:30:00');
        $system = $this->system();
        foreach ([['10:00', 100, 200, true], ['10:30', 120, 400, true], ['11:00', 150, 600, true], ['11:30', null, null, false]] as [$time, $requests, $latency, $ok]) {
            HubCheck::create([
                'hub_system_id' => $system->id, 'ok' => $ok, 'latency_ms' => $latency, 'error' => $ok ? null : 'HTTP 500',
                'summary' => $ok ? ['requests' => $requests] : null, 'checked_at' => "2026-12-19 {$time}:00",
            ]);
        }

        $series = collect(app(HubStats::class)->series('24h'))->keyBy('label');
        $this->assertCount(24, $series);
        $this->assertNull($series['10:00']['requests'], 'the first reading has nothing to grow from');
        $this->assertSame(30, $series['11:00']['requests']);
        $this->assertSame(300, $series['10:00']['latency']);
        $this->assertSame(50.0, $series['11:00']['uptime']);
        $this->assertNull($series['09:00']['uptime']);

        $this->assertSame(150, app(HubStats::class)->series('7d')[6]['requests']);

        $outages = app(HubStats::class)->outages($system->id, '24h');
        $this->assertCount(1, $outages);
        $this->assertNull($outages[0]['to']);
    }

    public function test_performance_page_reports_slow_routes_and_queries_without_bindings(): void
    {
        $record = fn (string $url, int $ms, int $status = 200, array $slow = []) => [
            'type' => 'request', 'method' => 'GET', 'url' => $url, 'execution_time_ms' => $ms, 'status' => $status,
            'timestamp' => '2026-12-19T09:15:00+03:00', 'queries' => ['query_count' => 3, 'slow_queries' => $slow],
        ];
        $this->records = [
            $record('http://demo.test/orders/1', 100),
            $record('http://demo.test/orders/2', 3000, 500, [['sql' => 'select * from orders where phone = ?', 'bindings' => ['0770000000'], 'time_ms' => 900]]),
            $record('http://demo.test/', 700),
        ];
        $this->fakeRemote();
        $this->system();
        $this->signIn();

        $this->get('/performance?date=2026-12-19')->assertOk()
            ->assertSee('GET /orders/{id}')
            ->assertSee('select * from orders where phone = ?')
            ->assertDontSee('0770000000');

        $report = app(\App\Services\Performance::class)->summarize($this->records);
        $this->assertSame(700, $report['p50']);
        $this->assertSame(3000, $report['p95']);
        $this->assertSame(1, $report['failed']);
        $this->assertSame(0.5, $report['apdex']);
        $this->assertSame(2, $report['transactions'][0]['count']);
    }

    public function test_the_dashboard_suggests_what_to_fix(): void
    {
        $this->fakeRemote();
        $this->signIn();
        $this->system()->update(['health' => ['disk_used_percent' => 97, 'scheduler_last_run' => null]]);

        $this->get('/')->assertOk()
            ->assertSee('القرص ممتلئ 97%')
            ->assertSee('الـ cron لا يعمل')
            ->assertSee('السحب الدوري متوقف');
    }

    public function test_guests_reach_nothing_but_the_login_page(): void
    {
        $system = $this->system();
        $id = $system->id;

        foreach ([
            '/', '/systems/demo', '/alerts', '/performance', '/logs', '/errors', '/servers', '/settings',
            '/manage/systems', '/manage/systems/create', "/manage/systems/{$id}/edit",
        ] as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->post('/settings/migrate', ['mode' => 'fresh', 'confirm' => 1])->assertRedirect('/login');
        $this->post("/servers/{$id}/close", ['closed' => 1])->assertRedirect('/login');
        $this->delete("/manage/systems/{$id}")->assertRedirect('/login');
        $this->post('/logs/clear')->assertRedirect('/login');
        $this->getJson('/api/hub/snapshot')->assertUnauthorized();
        $this->assertFalse((bool) $system->refresh()->activation_block);
        $this->assertFalse($system->trashed());

        $this->get('/login')->assertOk()->assertSee('name="password"', false);
    }

    public function test_login_logout_and_the_limit_on_wrong_passwords(): void
    {
        $user = User::factory()->create(['password' => 'right-password-1']);
        $login = fn (string $password) => $this->post('/login', ['email' => $user->email, 'password' => $password]);

        $login('wrong')->assertSessionHasErrors('email');
        $this->assertGuest();

        $login('right-password-1')->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $login('wrong');
        }
        $login('right-password-1')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_login_is_created_from_the_command_line(): void
    {
        $this->artisan('hub:user owner@example.com')
            ->expectsQuestion('Password (10 characters or more)', 'short')
            ->assertFailed();
        $this->assertSame(0, User::count());

        $this->artisan('hub:user Owner@Example.com')
            ->expectsQuestion('Password (10 characters or more)', 'a-long-password')
            ->expectsQuestion('Repeat the password', 'a-long-password')
            ->assertSuccessful();

        $this->post('/login', ['email' => 'owner@example.com', 'password' => 'a-long-password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_telegram_is_set_up_from_the_settings_page(): void
    {
        $path = storage_path('framework/testing/telegram.json');
        @unlink($path);
        config(['services.telegram' => ['bot_token' => '', 'chat_id' => ''], 'systems.telegram_path' => $path]);
        $token = '123456:'.str_repeat('a', 35);
        Http::fake([
            '*/getUpdates' => Http::response(['result' => [['message' => ['chat' => ['id' => 987]]]]]),
            '*/sendMessage' => Http::response(['ok' => true]),
        ]);
        $this->signIn();
        $this->assertFalse(app(TelegramNotifier::class)->configured());

        $this->post('/settings/telegram', ['bot_token' => 'nonsense'])->assertSessionHasErrors('bot_token');
        $this->assertArrayNotHasKey('bot_token', session()->getOldInput());

        $this->post('/settings/telegram', ['bot_token' => $token])->assertSessionHas('success');
        $this->assertSame(['bot_token' => $token, 'chat_id' => '987'], app(TelegramNotifier::class)->credentials());
        $this->assertStringNotContainsString($token, file_get_contents($path));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '987');
        $this->get('/settings')->assertOk()->assertDontSee($token);

        @unlink($path);
    }

    public function test_licensing_pages_are_gone(): void
    {
        foreach (['/activations', '/licenses', '/licenses/create'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_the_agent_package_answers_what_the_hub_asks(): void
    {
        config(['monitor.enabled' => false]);
        $this->app->register(\MonitorHub\Agent\Providers\MonitorServiceProvider::class);

        foreach (['overview', 'status', 'laravel-logs', 'laravel-log-files', 'alerts', 'metrics', 'dates', 'logs'] as $endpoint) {
            $this->getJson('/monitor/api/'.$endpoint)->assertOk();
        }
        $this->get('/monitor/dashboard')->assertOk();
        $this->getJson('/monitor/api/health')->assertOk()->assertJsonStructure(['health' => ['disk_used_percent', 'php']]);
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
