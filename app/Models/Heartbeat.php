<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Heartbeat extends Model
{
    use MassPrunable;

    protected $fillable = ['monitor_id', 'status', 'ping', 'message', 'checked_at'];

    protected $casts = [
        'checked_at' => 'datetime',
        'ping'       => 'integer',
        'status'     => 'integer',
    ];

    // ----------------------------------------------------------------
    // Relations
    // ----------------------------------------------------------------

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    // ----------------------------------------------------------------
    // Prunable – removes heartbeats older than 30 days.
    // Run via:  php artisan model:prune
    // ----------------------------------------------------------------

    public function prunable(): Builder
    {
        return static::where('checked_at', '<', now()->subDays(30));
    }
}