<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = [
        'monitor_id', 'subject', 'issuer', 'valid_from', 'valid_to', 'serial_number'
    ];
    
    protected $casts = [
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
    ];
    
    public function monitor()
    {
        return $this->belongsTo(Monitor::class);
    }
    
    public function isExpired(): bool
    {
        return $this->valid_to && $this->valid_to->isPast();
    }
    
    public function isExpiringSoon(int $days = 30): bool
    {
        if (!$this->valid_to || $this->isExpired()) {
            return false;
        }
        
        return $this->valid_to->diffInDays(now()) <= $days;
    }
}