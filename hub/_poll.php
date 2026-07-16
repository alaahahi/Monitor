<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$s = app(App\Services\MonitorPoller::class)->snapshot(true);
echo 'online '.$s['totals']['online'].'/'.$s['totals']['total'].PHP_EOL;
foreach ($s['systems'] as $sys) {
    echo sprintf("%-22s %-8s %s\n", $sys['system_id'], ($sys['ok']??false)?'online':'offline', $sys['project']??$sys['error']);
}
