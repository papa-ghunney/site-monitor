<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusPage extends Model
{
    protected $fillable = ['slug', 'title', 'description', 'footer_text', 'theme'];

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitors');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StatusPageGroup::class)->orderBy('order');
    }
}