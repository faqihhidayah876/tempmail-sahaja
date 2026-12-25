<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MailOutboundService
{
    public const MAX_RECIPIENTS = 5;

    /**
     * @param  array<int, string>  $toAddresses
     */
    public static function sendFromMailbox(
        Mailbox $sender,
        array $toAddresses,
        string $subject,
        string $bodyText,
        ?string $bodyHtml = null
    ): array {
        $domain = Str::lower((string) config('tempmail.domain', 'sahaja-ai.my.id'));
        $subject = trim(mb_substr($subject, 0, 500)) ?: '(no subject)';
        $bodyText = mb_substr($bodyText, 0, 50000);
        $bodyHtml = $bodyHtml !== null && $bodyHtml !== '' ? mb_substr($bodyHtml, 0, 100000) : null;
        $sizeKb = max(1, min(5000, (int) ceil(strlen($bodyText) / 1024)));

        $cleanRecipients = [];
        foreach ($toAddresses as $raw) {
            $addr = Str::lower(trim($raw));
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $cleanRecipients[] = $addr;
            }
        }
        $cleanRecipients = array_slice(array_values(array_unique($cleanRecipients)), 0, self::MAX_RECIPIENTS);

        $results = [];
        $sentInternalCount = 0;
        $sentExternalCount = 0;
        $failedCount = 0;
        $errors = [];

        foreach ($cleanRecipients as $to) {
            $parts = explode('@', $to, 2);
            $localPart = $parts[0] ?? '';
            $toDomain = Str::lower($parts[1] ?? '');

            if ($toDomain === $domain) {
                $target = MailboxService::findActiveByLocalPartOrAlias($localPart);
                if (! $target) {
                    $failedCount++;
                    $msg = "Mailbox internal {$to} tidak ditemukan atau kedaluwarsa.";
                    $errors[] = $msg;
                    $results[] = ['to' => $to, 'status' => 'failed', 'error' => $msg];
                    continue;
                }

                $otpCode = EmailIngestService::extractOtp($subject.' '.$bodyText);
                $label = EmailIngestService::classifyLabel($subject, $sender->address, $bodyText, $otpCode);

                TempEmail::create([
                    'mailbox_id' => $target->id,
                    'sender_name' => $sender->address,
                    'sender_email' => $sender->address,
                    'recipient_email' => $to,
                    'subject' => $subject,
                    'thread_id' => EmailIngestService::computeThreadId($subject, $target->local_part),
                    'otp_code' => $otpCode,
                    'label' => $label,
                    'body_html' => $bodyHtml,
                    'body_text' => $bodyText,
                    'size_kb' => $sizeKb,
                    'is_admin_message' => false,
                    'is_internal' => true,
                    'is_sent' => false,
                    'delivery_status' => 'sent_internal',
                    'delivery_error' => null,
                    'is_read' => false,
                    'is_starred' => false,
                    'is_deleted' => false,
                    'received_at' => now(),
                ]);

                $sentInternalCount++;
                $results[] = ['to' => $to, 'status' => 'sent_internal', 'error' => null];
            } else {
                $extResult = self::sendExternal($sender->address, $to, $subject, $bodyText, $bodyHtml);
                if ($extResult['ok']) {
                    $sentExternalCount++;
                    $results[] = ['to' => $to, 'status' => 'sent_external', 'error' => null];
                } else {
                    $failedCount++;
                    $errors[] = "{$to}: {$extResult['error']}";
                    $results[] = ['to' => $to, 'status' => 'failed', 'error' => $extResult['error']];
                }
            }
        }

        $sentCount = $sentInternalCount + $sentExternalCount;
        $overallStatus = $sentCount === 0
            ? 'failed'
            : ($sentExternalCount > 0 ? 'sent_external' : 'sent_internal');

        $deliveryError = ! empty($errors) ? mb_substr(implode(' | ', $errors), 0, 500) : null;

        // Always record copy in sender's Sent folder
        $sentCopy = TempEmail::create([
            'mailbox_id' => $sender->id,
            'sender_name' => $sender->address,
            'sender_email' => $sender->address,
            'recipient_email' => mb_substr(implode(', ', $cleanRecipients), 0, 255),
            'subject' => $subject,
            'thread_id' => EmailIngestService::computeThreadId($subject, $sender->local_part),
            'label' => 'inbox',
            'body_html' => $bodyHtml,
            'body_text' => $bodyText,
            'size_kb' => $sizeKb,
            'is_admin_message' => false,
            'is_internal' => $sentExternalCount === 0 && $sentInternalCount > 0,
            'is_sent' => true,
            'delivery_status' => $overallStatus,
            'delivery_error' => $deliveryError,
            'is_read' => true,
            'is_starred' => false,
            'is_deleted' => false,
            'received_at' => now(),
        ]);

        return [
            'success' => $sentCount > 0,
            'status' => $overallStatus,
            'sent_id' => $sentCopy->id,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'results' => $results,
            'message' => $sentCount > 0
                ? ($failedCount > 0 ? "Terkirim ke {$sentCount} penerima ({$failedCount} gagal)." : "Email terkirim ke {$sentCount} penerima.")
                : ($deliveryError ?: 'Pengiriman email gagal.'),
        ];
    }

    protected static function sendExternal(
        string $from,
        string $to,
        string $subject,
        string $text,
        ?string $html = null
    ): array {
        $workerUrl = (string) config('tempmail.outbound.worker_send_url', '');
        $workerSecret = (string) config('tempmail.outbound.worker_secret', '');

        if ($workerUrl !== '' && $workerSecret !== '') {
            try {
                $resp = Http::timeout(8)
                    ->withHeaders([
                        'X-Outbound-Secret' => $workerSecret,
                        'Accept' => 'application/json',
                    ])
                    ->post($workerUrl, [
                        'from' => $from,
                        'to' => $to,
                        'subject' => $subject,
                        'text' => $text,
                        'html' => $html,
                    ]);

                if ($resp->successful() && ($resp->json('ok') !== false)) {
                    return ['ok' => true, 'error' => null];
                }

                $workerErr = (string) ($resp->json('error') ?: 'HTTP '.$resp->status());
            } catch (Throwable $e) {
                $workerErr = 'Worker tidak dapat dijangkau.';
            }
        } else {
            $workerErr = null;
        }

        // Optional HTTP Relay fallback
        $relayUrl = (string) config('tempmail.outbound.relay_url', '');
        $relayKey = (string) config('tempmail.outbound.relay_key', '');
        if ($relayUrl !== '' && $relayKey !== '') {
            try {
                $resp = Http::timeout(8)
                    ->withHeaders([
                        'Authorization' => "Bearer {$relayKey}",
                        'Accept' => 'application/json',
                    ])
                    ->post($relayUrl, [
                        'from' => $from,
                        'to' => $to,
                        'subject' => $subject,
                        'text' => $text,
                        'html' => $html,
                    ]);

                if ($resp->successful()) {
                    return ['ok' => true, 'error' => null];
                }
            } catch (Throwable) {
                // fall through
            }
        }

        return [
            'ok' => false,
            'error' => $workerErr
                ? "Pengiriman eksternal gagal ({$workerErr})."
                : 'Pengiriman eksternal belum dikonfigurasi / penerima belum terverifikasi.',
        ];
    }
}

