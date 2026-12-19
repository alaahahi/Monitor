<?php

use App\Models\HubCheck;
use App\Models\User;
use App\Services\LicenseIssuer;
use App\Services\MonitorRunner;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('hub:poll {--all : Ignore per-system intervals}', function (MonitorRunner $runner) {
    $result = $runner->run(all: (bool) $this->option('all'));
    $this->info("Checked {$result['checked']}, offline {$result['offline']}");
})->purpose('Poll due systems, store history, group errors and send alerts');

Artisan::command('hub:reminders', function (ReminderService $reminders) {
    $this->info('Sent '.$reminders->run());
})->purpose('Send server activation and SSL expiry reminders');

Artisan::command('hub:prune {--days=30}', function () {
    $deleted = HubCheck::query()->where('checked_at', '<', now()->subDays(max(1, (int) $this->option('days'))))->delete();
    $this->info("Deleted {$deleted} old checks");
})->purpose('Delete old check history');

Artisan::command('hub:license-keys', function (LicenseIssuer $issuer) {
    if (! $issuer->hasKeys()) {
        $issuer->generateKeys();
        $this->info('Created '.$issuer->keyPath().' — keep a backup.');
    }
    $this->line('Set on each site that uses server activation:');
    $this->line('MONITOR_HUB_PUBLIC_KEY='.$issuer->publicKey());
})->purpose('Create the server activation signing key and print the public key');

Artisan::command('hub:user {email} {--name=Admin}', function () {
    $email = mb_strtolower((string) $this->argument('email'));
    $password = (string) $this->secret('Password (10 characters or more)');

    $check = Validator::make(compact('email', 'password'), ['email' => 'required|email', 'password' => 'required|min:10']);
    if ($check->fails()) {
        foreach ($check->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    if ($password !== (string) $this->secret('Repeat the password')) {
        $this->error('The passwords do not match.');

        return 1;
    }

    User::query()->updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => $password]);
    $this->info("Saved. Sign in as {$email}.");

    return 0;
})->purpose('Create a Hub login, or set a new password for it');

Schedule::command('hub:poll')->everyMinute()->withoutOverlapping(10);
Schedule::command('hub:reminders')->dailyAt('09:00');
Schedule::command('hub:prune')->daily();
