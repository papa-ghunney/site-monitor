<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationChannel extends Model
{
    protected $fillable = [
        'name',
        'type',
        'config',
        'is_active'
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean'
    ];

    // Helper methods
    public function getFormattedConfigAttribute()
    {
        return json_decode($this->config, true);
    }

    public function isEmail(): bool
    {
        return $this->type === 'email';
    }

    public function isSlack(): bool
    {
        return $this->type === 'slack';
    }

    public function isWebhook(): bool
    {
        return $this->type === 'webhook';
    }

    public function isTelegram(): bool
    {
        return $this->type === 'telegram';
    }
}