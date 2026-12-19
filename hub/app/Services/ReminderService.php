<?php

namespace App\Services;

use App\Models\HubLicense;
use App\Models\HubSystem;

class ReminderService
{
    public function __construct(protected TelegramNotifier $telegram) {}

    /** One reminder when an item enters its warning window and one when it expires. */
    public function run(): int
    {
        $sent = 0;

        foreach (HubLicense::query()->with('system')->get() as $license) {
            $license->syncComputedStatus();
            if ($license->status === 'active') {
                continue;
            }

            $sent += (int) $this->telegram->once(
                "license:{$license->id}:{$license->renews_at->toDateString()}:{$license->status}",
                "📅 ترخيص {$license->customer_name} ({$license->system?->name}): {$license->renewalLabel()}"
            );
        }

        foreach (HubSystem::query()->whereNotNull('activated_until')->get() as $system) {
            $days = ServerActivation::daysLeft($system);
            if ($days > ServerActivation::warningDays($system)) {
                continue;
            }

            $stage = $days < 0 ? 'expired' : 'soon';
            $sent += (int) $this->telegram->once(
                "server:{$system->id}:{$system->activated_until->toDateString()}:{$stage}",
                "🖥️ تفعيل سيرفر {$system->name}: ".($days < 0 ? 'انتهى' : "متبقي {$days} يوم")
            );
        }

        foreach (HubSystem::query()->where('enabled', true)->whereNotNull('ssl_expires_at')->get() as $system) {
            $days = (int) floor(now()->diffInDays($system->ssl_expires_at, false));
            if ($days > 14) {
                continue;
            }

            $stage = $days < 0 ? 'expired' : ($days <= 3 ? 'urgent' : 'soon');
            $sent += (int) $this->telegram->once(
                "ssl:{$system->id}:{$system->ssl_expires_at->toDateString()}:{$stage}",
                "🔒 شهادة SSL لـ {$system->name}: ".($days < 0 ? 'منتهية' : "تنتهي خلال {$days} يوم")
            );
        }

        return $sent;
    }
}
