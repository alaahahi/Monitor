<?php

namespace MonitorHub\Agent\Console;

use Illuminate\Console\Command;
use MonitorHub\Agent\Licensing\LicenseManager;

class ActivateLicenseCommand extends Command
{
    protected $signature = 'monitor:license {key? : Key issued by Monitor Hub}';

    protected $description = 'Activate a license key, or show the current status';

    public function handle(LicenseManager $license): int
    {
        if (! $key = $this->argument('key')) {
            $this->line('Fingerprint: '.$license->fingerprint());
            $this->line(json_encode($license->status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $result = $license->activate($key);
        $result['success'] ? $this->info($result['message']) : $this->error($result['message']);

        return $result['success'] ? self::SUCCESS : self::FAILURE;
    }
}
