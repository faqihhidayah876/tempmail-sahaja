<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mailbox extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'local_part',
        'address',
        'token',
        'lifespan',
        'expires_at',
        'ip_created',
        'last_accessed_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    public function emails(): HasMany
    {
        return $this->hasMany(TempEmail::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            $w->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }
}

