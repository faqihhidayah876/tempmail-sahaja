<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CloudSahajaService
{
    public const MAX_ATTACHMENTS_COUNT = 3;

    public const MAX_ATTACHMENTS_TOTAL_KB = 2048;

    public static function saveEmailToCloud(User $user, TempEmail $email, Mailbox $mailbox): array
    {
        if ($user->provider !== 'sahaja_id' || empty($user->provider_user_id) || empty($user->access_token)) {
            return [
                'ok' => false,
                'status_code' => 401,
                'error' => 'login_required',
                'message' => 'Masuk dengan SAHAJA ID untuk menyimpan ke Cloud Sahaja.',
            ];
        }

        $baseUrl = rtrim((string) config('tempmail.suite.cloud_sahaja.base_url', 'https://cloud.sahaja-ai.my.id'), '/');
        $savePath = '/'.ltrim((string) config('tempmail.suite.cloud_sahaja.save_endpoint', '/api/integrations/tempmail/save'), '/');
        $timeout = max(3, (int) config('tempmail.suite.cloud_sahaja.timeout', 15));
        $internalSecret = (string) config('tempmail.suite.cloud_sahaja.internal_secret', '');

        $rawBody = ! empty(trim((string) $email->body_text))
            ? (string) $email->body_text
            : (string) ($email->body_html ?? '');
        $cleanBodyText = mb_substr(MailAiService::stripHtmlAndCss($rawBody), 0, 20000);

        $rawMeta = is_array($email->attachments_meta) ? $email->attachments_meta : [];
        $attachmentsMeta = [];
        $attachmentsData = [];
        $totalAttKb = 0;
        $truncated = false;

        foreach ($rawMeta as $att) {
            $name = (string) ($att['name'] ?? 'attachment');
            $mime = (string) ($att['mime'] ?? 'application/octet-stream');
            $sizeKb = max(0, (int) ($att['size_kb'] ?? 0));

            $attachmentsMeta[] = [
                'name' => $name,
                'mime' => $mime,
                'size_kb' => $sizeKb,
            ];

            if (
                ! empty($att['stored_path'])
                && Storage::disk('local')->exists($att['stored_path'])
                && count($attachmentsData) < self::MAX_ATTACHMENTS_COUNT
                && ($totalAttKb + $sizeKb) <= self::MAX_ATTACHMENTS_TOTAL_KB
            ) {
                $bytes = Storage::disk('local')->get($att['stored_path']);
                $actualKb = max(1, (int) ceil(strlen($bytes) / 1024));
                if (($totalAttKb + $actualKb) <= self::MAX_ATTACHMENTS_TOTAL_KB) {
                    $attachmentsData[] = [
                        'name' => $name,
                        'mime' => $mime,
                        'size_kb' => $actualKb,
                        'content_base64' => base64_encode($bytes),
                    ];
                    $totalAttKb += $actualKb;
                } else {
                    $truncated = true;
                }
            } elseif (! empty($att['stored_path'])) {
                $truncated = true;
            }
        }

        $sizeKb = max(1, (int) ($email->size_kb ?: ceil(strlen($cleanBodyText) / 1024)));

        $payload = [
            'source' => 'sahaja-mail',
            'sahaja_user_id' => (string) $user->provider_user_id,
            'sahaja_email' => (string) ($user->sahaja_email ?: $user->email),
            'username' => (string) ($user->username ?? ''),
            'subject' => (string) ($email->subject ?: '(no subject)'),
            'sender_name' => (string) ($email->sender_name ?? ''),
            'sender_email' => (string) ($email->sender_email ?? ''),
            'received_at' => $email->received_at?->toIso8601String(),
            'body_text' => $cleanBodyText,
            'attachments_meta' => $attachmentsMeta,
            'attachments_data' => $attachmentsData,
            'truncated' => $truncated,
            'size_kb' => $sizeKb,
            'email_local_id' => $email->id,
            'mailbox_address' => $mailbox->address,
        ];

        $headers = [
            'Authorization' => 'Bearer '.$user->access_token,
            'Accept' => 'application/json',
            'X-Sahaja-Id-User' => (string) $user->provider_user_id,
            'X-Sahaja-Id-Email' => (string) ($user->sahaja_email ?: $user->email),
        ];

        if ($internalSecret !== '') {
            $headers['X-Internal-Secret'] = $internalSecret;
        }

        try {
            $response = Http::timeout($timeout)
                ->withHeaders($headers)
                ->post($baseUrl.$savePath, $payload);

            if ($response->status() === 200 || $response->status() === 201) {
                $data = $response->json() ?: [];

                return [
                    'ok' => true,
                    'status_code' => 200,
                    'message' => (string) ($data['message'] ?? 'Email disimpan ke Cloud Sahaja.'),
                    'cloud_file_id' => $data['cloud_file_id'] ?? null,
                    'cloud_url' => $data['url'] ?? $data['cloud_url'] ?? null,
                ];
            }

            if ($response->status() === 401 || $response->status() === 403) {
                return [
                    'ok' => false,
                    'status_code' => 422,
                    'error' => 'cloud_auth_failed',
                    'message' => 'Sesi SAHAJA ID tidak valid atau Cloud Sahaja belum mengenali akun ini.',
                ];
            }

            if ($response->status() === 404) {
                return [
                    'ok' => false,
                    'status_code' => 422,
                    'error' => 'cloud_user_not_linked',
                    'message' => (string) ($response->json('message') ?: 'Buka Cloud Sahaja dan masuk dengan SAHAJA ID terlebih dahulu.'),
                ];
            }

            if ($response->status() === 422) {
                return [
                    'ok' => false,
                    'status_code' => 422,
                    'error' => (string) ($response->json('error') ?: 'cloud_validation_error'),
                    'message' => (string) ($response->json('message') ?: 'Gagal menyimpan ke Cloud Sahaja (kuota/validasi).'),
                ];
            }

            return [
                'ok' => false,
                'status_code' => 502,
                'error' => 'cloud_error',
                'message' => 'Cloud Sahaja mengembalikan status HTTP '.$response->status().'.',
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status_code' => 502,
                'error' => 'cloud_unreachable',
                'message' => 'Cloud Sahaja tidak dapat dihubungi saat ini.',
            ];
        }
    }
}
