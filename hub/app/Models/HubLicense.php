<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class HubLicense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hub_system_id',
        'customer_name',
        'license_key',
        'plan',
        'starts_at',
        'renews_at',
        'remind_days',
        'status',
        'notes',
        'domain',
        'fingerprint',
        'type',
        'signed_key',
        'issued_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'renews_at' => 'date',
            'remind_days' => 'integer',
            'issued_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function system(): BelongsTo
    {
        return $this->belongsTo(HubSystem::class, 'hub_system_id');
    }

    public function daysUntilRenewal(): int
    {
        $today = now()->startOfDay();
        $renew = $this->renews_at->copy()->startOfDay();

        return (int) $today->diffInDays($renew, false);
    }

    public function computedStatus(): string
    {
        $days = $this->daysUntilRenewal();

        if ($days < 0) {
            return 'expired';
        }

        if ($days <= (int) $this->remind_days) {
            return 'expiring';
        }

        return 'active';
    }

    public function syncComputedStatus(): void
    {
        $status = $this->computedStatus();
        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->saveQuietly();
        }
    }

    public function renewalLabel(): string
    {
        $days = $this->daysUntilRenewal();

        if ($days < 0) {
            return 'منتهي منذ '.abs($days).' يوم';
        }

        if ($days === 0) {
            return 'ينتهي اليوم';
        }

        return 'متبقي '.$days.' يوم';
    }
}
