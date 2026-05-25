<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = [
        'monitor_id',
        'type',
        'channel_type',
        'message',
        'sent',
        'error_message'
    ];

    protected $casts = [
        'sent' => 'boolean'
    ];

    public function monitor()
    {
        return $this->belongsTo(Monitor::class);
    }
}