<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Throwable;

class EmailIngestService
{
    public static function ingest(array $payload): ?TempEmail
    {
        $recipient = trim((string) ($payload['to'] ?? ''));
        if ($recipient === '' || ! str_contains($recipient, '@')) {
            return null;
        }

        if (preg_match('/<([^>]+)>/', $recipient, $matches)) {
            $recipient = trim($matches[1]);
        }

        $localPart = Str::lower(explode('@', $recipient, 2)[0]);
        if ($localPart === '') {
            return null;
        }

        $mailbox = Mailbox::active()
            ->where('local_part', $localPart)
            ->first();

        if (! $mailbox) {
            return null;
        }

        $bodyHtml = isset($payload['body_html']) && $payload['body_html'] !== ''
            ? mb_substr((string) $payload['body_html'], 0, 1_000_000)
            : null;

        $bodyText = isset($payload['body_text']) && $payload['body_text'] !== ''
            ? mb_substr((string) $payload['body_text'], 0, 200_000)
            : null;

        $rawSizeKb = is_numeric($payload['size_kb'] ?? null) ? (int) $payload['size_kb'] : 0;
        $sizeKb = max(0, min($rawSizeKb, 5000));

        $subject = trim(mb_substr((string) ($payload['subject'] ?? ''), 0, 500));
        if ($subject === '') {
            $subject = '(no subject)';
        }

        $senderName = trim(mb_substr((string) ($payload['from_name'] ?? ''), 0, 255));
        $senderEmail = trim(mb_substr((string) ($payload['from_email'] ?? ''), 0, 255));

        $receivedAt = now();
        if (! empty($payload['received_at'])) {
            try {
                $receivedAt = Carbon::parse($payload['received_at']);
            } catch (Throwable) {
                $receivedAt = now();
            }
        }

        return TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_name' => $senderName !== '' ? $senderName : null,
            'sender_email' => $senderEmail !== '' ? $senderEmail : null,
            'recipient_email' => mb_substr($recipient, 0, 255),
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'body_text' => $bodyText,
            'size_kb' => $sizeKb,
            'is_admin_message' => false,
            'is_read' => false,
            'is_starred' => false,
            'is_deleted' => false,
            'deleted_at' => null,
            'received_at' => $receivedAt,
        ]);
    }
}

