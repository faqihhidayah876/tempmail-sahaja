<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TempEmail extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'mailbox_id',
        'sender_name',
        'sender_email',
        'recipient_email',
        'subject',
        'body_html',
        'body_text',
        'size_kb',
        'is_admin_message',
        'is_read',
        'is_starred',
        'is_deleted',
        'deleted_at',
        'received_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'size_kb' => 'integer',
        'is_admin_message' => 'boolean',
        'is_read' => 'boolean',
        'is_starred' => 'boolean',
        'is_deleted' => 'boolean',
        'deleted_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(Mailbox::class);
    }

    public function scopeInbox(Builder $query): Builder
    {
        return $query->where('is_deleted', false);
    }

    public function scopeStarred(Builder $query): Builder
    {
        return $query->where('is_starred', true)->where('is_deleted', false);
    }

    public function scopeTrash(Builder $query): Builder
    {
        return $query->where('is_deleted', true);
    }

    public function toListItemArray(): array
    {
        $rawPreview = $this->body_text ?: strip_tags((string) ($this->body_html ?? ''));
        $cleanPreview = trim(preg_replace('/\s+/', ' ', $rawPreview) ?? '');

        return [
            'id' => $this->id,
            'sender_name' => $this->sender_name ?: $this->sender_email ?: 'Unknown',
            'sender_email' => $this->sender_email,
            'subject' => $this->subject ?: '(no subject)',
            'preview' => Str::limit($cleanPreview, 90),
            'received_at' => $this->received_at?->toIso8601String(),
            'is_read' => $this->is_read,
            'is_starred' => $this->is_starred,
            'is_admin_message' => $this->is_admin_message,
            'has_html' => ! empty($this->body_html),
        ];
    }
}

