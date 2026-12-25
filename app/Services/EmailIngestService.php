<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EmailIngestService
{
    public const MAX_ATTACHMENTS_COUNT = 3;

    public const MAX_ATTACHMENTS_TOTAL_KB = 2048;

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

        $plainForAnalysis = trim($subject.' '.($bodyText ?: strip_tags((string) ($bodyHtml ?? ''))));
        $otpCode = self::extractOtp($plainForAnalysis);
        $label = self::classifyLabel($subject, $senderEmail, $plainForAnalysis, $otpCode);
        $threadId = self::computeThreadId($subject, $localPart, $payload['in_reply_to'] ?? $payload['references'] ?? null);
        $attachmentsMeta = self::processAttachments($mailbox->id, $payload);

        $email = TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_name' => $senderName !== '' ? $senderName : null,
            'sender_email' => $senderEmail !== '' ? $senderEmail : null,
            'recipient_email' => mb_substr($recipient, 0, 255),
            'subject' => $subject,
            'thread_id' => $threadId,
            'otp_code' => $otpCode,
            'label' => $label,
            'body_html' => $bodyHtml,
            'body_text' => $bodyText,
            'attachments_meta' => ! empty($attachmentsMeta) ? $attachmentsMeta : null,
            'size_kb' => $sizeKb,
            'is_admin_message' => false,
            'is_internal' => false,
            'is_read' => false,
            'is_starred' => false,
            'is_deleted' => false,
            'deleted_at' => null,
            'received_at' => $receivedAt,
        ]);

        if ($otpCode && $mailbox->telegram_chat_id) {
            TelegramBotService::notifyOtp($mailbox, $email);
        }

        return $email;
    }

    public static function extractOtp(string $text): ?string
    {
        if ($text === '') {
            return null;
        }

        if (preg_match('/\b(?:otp|kode|verifikasi|verification|verify|code|pin|masuk|login|passcode|token)\D{0,24}(\d{4,8})\b/i', $text, $m)) {
            return $m[1];
        }

        if (preg_match('/\b(\d{4,8})\D{0,20}(?:adalah|is your|kode|otp|code|verifikasi|verification)\b/i', $text, $m)) {
            return $m[1];
        }

        $head = mb_substr($text, 0, 240);
        if (preg_match('/\b(\d{6})\b/', $head, $m)) {
            return $m[1];
        }

        return null;
    }

    public static function classifyLabel(string $subject, string $senderEmail, string $text, ?string $otpCode): string
    {
        if ($otpCode !== null) {
            return 'otp';
        }

        $haystack = Str::lower($subject.' '.$senderEmail.' '.mb_substr($text, 0, 500));

        if (preg_match('/\b(promo|diskon|discount|penawaran|newsletter|sale|voucher|cashback|unsubscribe|kupon|deal)\b/i', $haystack)) {
            return 'promo';
        }

        if (preg_match('/\b(facebook|instagram|twitter|x\.com|linkedin|tiktok|discord|reddit|youtube|pinterest)\b/i', $haystack)) {
            return 'social';
        }

        if (preg_match('/\b(google|github|cloudflare|aws|microsoft|apple|invoice|billing|payment|tagihan|security|keamanan|alert|penting|important|receipt)\b/i', $haystack)) {
            return 'important';
        }

        return 'inbox';
    }

    public static function computeThreadId(string $subject, string $localPart, ?string $referenceHeader = null): string
    {
        if (! empty($referenceHeader)) {
            $firstRef = trim(explode(' ', trim($referenceHeader))[0]);
            if ($firstRef !== '') {
                return sha1($firstRef.'|'.$localPart);
            }
        }

        $normalized = Str::lower(trim((string) preg_replace('/^((re|fwd|fw):\s*)+/i', '', $subject)));
        if ($normalized === '') {
            $normalized = '(no subject)';
        }

        return sha1($normalized.'|'.$localPart);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function processAttachments(int $mailboxId, array $payload): array
    {
        $metaList = is_array($payload['attachments_meta'] ?? null) ? $payload['attachments_meta'] : [];
        $dataList = is_array($payload['attachments_data'] ?? null) ? $payload['attachments_data'] : [];

        if (empty($metaList) && ! empty($dataList)) {
            foreach ($dataList as $item) {
                $metaList[] = [
                    'name' => (string) ($item['name'] ?? 'attachment.bin'),
                    'size_kb' => (int) ($item['size_kb'] ?? 0),
                    'mime' => (string) ($item['mime'] ?? 'application/octet-stream'),
                ];
            }
        }

        if (empty($metaList)) {
            return [];
        }

        $totalKb = 0;
        $storedCount = 0;
        $result = [];

        foreach ($metaList as $idx => $meta) {
            $rawName = (string) ($meta['name'] ?? 'file_'.($idx + 1));
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($rawName)) ?: 'attachment';
            $safeName = mb_substr($safeName, 0, 100);
            $mime = mb_substr((string) ($meta['mime'] ?? 'application/octet-stream'), 0, 128);
            $sizeKb = max(0, (int) ($meta['size_kb'] ?? 0));
            $storedPath = null;

            $dataItem = $dataList[$idx] ?? null;
            if (
                is_array($dataItem)
                && ! empty($dataItem['content_base64'])
                && $storedCount < self::MAX_ATTACHMENTS_COUNT
                && ($totalKb + $sizeKb) <= self::MAX_ATTACHMENTS_TOTAL_KB
            ) {
                $decoded = base64_decode((string) $dataItem['content_base64'], true);
                if ($decoded !== false) {
                    $actualKb = (int) ceil(strlen($decoded) / 1024);
                    if (($totalKb + $actualKb) <= self::MAX_ATTACHMENTS_TOTAL_KB) {
                        $path = "private/temp_attachments/{$mailboxId}/".Str::uuid()."_{$safeName}";
                        Storage::disk('local')->put($path, $decoded);
                        $storedPath = $path;
                        $sizeKb = $actualKb;
                        $totalKb += $actualKb;
                        $storedCount++;
                    }
                }
            }

            $result[] = [
                'name' => $safeName,
                'size_kb' => $sizeKb,
                'mime' => $mime,
                'stored_path' => $storedPath,
            ];
        }

        return $result;
    }
}
