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
        'thread_id',
        'otp_code',
        'label',
        'body_html',
        'body_text',
        'attachments_meta',
        'size_kb',
        'phishing_score',
        'ai_summary',
        'is_admin_message',
        'is_internal',
        'is_sent',
        'delivery_status',
        'delivery_error',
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
        'phishing_score' => 'integer',
        'attachments_meta' => 'array',
        'is_admin_message' => 'boolean',
        'is_internal' => 'boolean',
        'is_sent' => 'boolean',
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
        return $query->where('is_deleted', false)->where('is_sent', false);
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('is_deleted', false)->where('is_sent', true);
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
        $attachments = is_array($this->attachments_meta) ? $this->attachments_meta : [];

        return [
            'id' => $this->id,
            'sender_name' => $this->is_sent
                ? ('Kepada: '.($this->recipient_email ?: 'Unknown'))
                : ($this->sender_name ?: $this->sender_email ?: 'Unknown'),
            'sender_email' => $this->sender_email,
            'recipient_email' => $this->recipient_email,
            'subject' => $this->subject ?: '(no subject)',
            'preview' => Str::limit($cleanPreview, 110),
            'received_at' => $this->received_at?->toIso8601String(),
            'is_read' => $this->is_read,
            'is_starred' => $this->is_starred,
            'is_admin_message' => $this->is_admin_message,
            'is_internal' => $this->is_internal,
            'is_sent' => $this->is_sent,
            'delivery_status' => $this->delivery_status ?: 'received',
            'delivery_error' => $this->delivery_error,
            'has_html' => ! empty($this->body_html),
            'otp_code' => $this->otp_code,
            'label' => $this->label ?: 'inbox',
            'thread_id' => $this->thread_id,
            'has_attachments' => count($attachments) > 0,
            'attachments_count' => count($attachments),
            'phishing_score' => $this->phishing_score,
        ];
    }
}
