<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubError extends Model
{
    protected $fillable = [
        'hub_system_id', 'fingerprint', 'level', 'message', 'sample',
        'occurrences', 'first_seen_at', 'last_seen_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['occurrences' => 'integer', 'resolved_at' => 'datetime'];
    }

    public function system(): BelongsTo
    {
        return $this->belongsTo(HubSystem::class, 'hub_system_id');
    }
}
