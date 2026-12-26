<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mailbox extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'local_part',
        'address',
        'token',
        'lifespan',
        'is_permanent',
        'visibility',
        'pin_hash',
        'prefix_alias',
        'aliases',
        'telegram_chat_id',
        'burn_after_read',
        'extended_count',
        'lookup_count',
        'share_token',
        'share_expires_at',
        'expires_at',
        'ip_created',
        'last_accessed_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token',
        'pin_hash',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_permanent' => 'boolean',
        'aliases' => 'array',
        'burn_after_read' => 'boolean',
        'extended_count' => 'integer',
        'lookup_count' => 'integer',
        'expires_at' => 'datetime',
        'share_expires_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(TempEmail::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isPrivate(): bool
    {
        return $this->visibility === 'private';
    }

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            $w->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }
}
