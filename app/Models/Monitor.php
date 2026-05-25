<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class Monitor extends Model
{
    protected $fillable = [
        'name', 'type', 'url', 'hostname', 'port', 'interval',
        'timeout', 'description', 'active', 'last_status', 'last_checked_at',
        'notify_on_down', 'notify_on_recovery', 'notify_on_certificate_expiry',
        'certificate_expiry_days',
    ];

    protected $casts = [
        'active'                        => 'boolean',
        'interval'                      => 'integer',
        'timeout'                       => 'integer',
        'last_checked_at'               => 'datetime',
        'notify_on_down'                => 'boolean',
        'notify_on_recovery'            => 'boolean',
        'notify_on_certificate_expiry'  => 'boolean',
        'certificate_expiry_days'       => 'integer',
        'last_status'                   => 'integer',
    ];

    // ----------------------------------------------------------------
    // Relations
    // ----------------------------------------------------------------

    public function latestHeartbeat(): HasOne
    {
        return $this->hasOne(Heartbeat::class)->latest('checked_at');
    }

    public function heartbeats(): HasMany
    {
        return $this->hasMany(Heartbeat::class);
    }

    public function latestCertificate(): HasOne
    {
        return $this->hasOne(Certificate::class)->latest('created_at');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    // ----------------------------------------------------------------
    // Accessors
    // ----------------------------------------------------------------

    /**
     * Average ping over the last $days days (ms).
     */
    public function getAveragePingAttribute(int $days = 1): ?float
    {
        $avgPing = $this->heartbeats()
            ->where('checked_at', '>=', Carbon::now()->subDays($days))
            ->whereNotNull('ping')
            ->avg('ping');

        return $avgPing ? round($avgPing, 2) : null;
    }

    /**
     * Uptime percentage over the last $days days.
     */
    public function getUptimeAttribute(int $days = 1): float
    {
        $heartbeats = $this->heartbeats()
            ->where('checked_at', '>=', Carbon::now()->subDays($days))
            ->get();

        if ($heartbeats->isEmpty()) {
            return 100.0;
        }

        $upCount = $heartbeats->where('status', 1)->count();

        return round(($upCount / $heartbeats->count()) * 100, 2);
    }

    /**
     * Human-readable current status array.
     */
    public function getStatusAttribute(): array
    {
        $heartbeat = $this->latestHeartbeat;

        if (! $heartbeat) {
            return ['text' => 'Unknown', 'class' => 'secondary', 'icon' => 'fa-question-circle'];
        }

        if ($heartbeat->status === 1) {
            return ['text' => 'Up',   'class' => 'success', 'icon' => 'fa-check-circle'];
        }

        return ['text' => 'Down', 'class' => 'danger',  'icon' => 'fa-exclamation-triangle'];
    }
}