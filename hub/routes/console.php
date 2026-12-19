<?php

use App\Models\HubCheck;
use App\Services\LicenseIssuer;
use App\Services\MonitorRunner;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hub:poll {--all : Ignore per-system intervals}', function (MonitorRunner $runner) {
    $result = $runner->run(all: (bool) $this->option('all'));
    $this->info("Checked {$result['checked']}, offline {$result['offline']}");
})->purpose('Poll due systems, store history, group errors and send alerts');

Artisan::command('hub:reminders', function (ReminderService $reminders) {
    $this->info('Sent '.$reminders->run());
})->purpose('Send license and SSL expiry reminders');

Artisan::command('hub:prune {--days=30}', function () {
    $deleted = HubCheck::query()->where('checked_at', '<', now()->subDays(max(1, (int) $this->option('days'))))->delete();
    $this->info("Deleted {$deleted} old checks");
})->purpose('Delete old check history');

Artisan::command('hub:license-keys', function (LicenseIssuer $issuer) {
    if (! $issuer->hasKeys()) {
        $issuer->generateKeys();
        $this->info('Created '.$issuer->keyPath().' — keep a backup.');
    }
    $this->line('Set on each licensed system:');
    $this->line('MONITOR_LICENSE_PUBLIC_KEY='.$issuer->publicKey());
})->purpose('Create the license signing key and print the public key');

Schedule::command('hub:poll')->everyMinute()->withoutOverlapping(10);
Schedule::command('hub:reminders')->dailyAt('09:00');
Schedule::command('hub:prune')->daily();
