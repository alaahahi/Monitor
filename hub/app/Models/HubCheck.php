<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubCheck extends Model
{
    public $timestamps = false;

    protected $fillable = ['hub_system_id', 'ok', 'http_status', 'latency_ms', 'error', 'summary', 'checked_at'];

    protected function casts(): array
    {
        return ['ok' => 'boolean', 'summary' => 'array', 'checked_at' => 'datetime'];
    }
}
