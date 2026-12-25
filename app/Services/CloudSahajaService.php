<?php

namespace App\Services;

use App\Models\TempEmail;
use Illuminate\Support\Facades\Http;
use Throwable;

class CloudSahajaService
{
    public static function saveEmail(TempEmail $email): array
    {
        $url = (string) config('tempmail.suite.cloud_sahaja.url', '');
        $apiKey = (string) config('tempmail.suite.cloud_sahaja.api_key', '');

        if ($url === '' || $apiKey === '') {
            return [
                'ok' => false,
                'synced' => false,
                'fallback_download' => true,
                'message' => 'Cloud Sahaja belum dikonfigurasi di server. Mengunduh salinan email secara lokal.',
            ];
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Accept' => 'application/json',
                ])
                ->post($url, [
                    'source' => 'tempmail-sahaja',
                    'recipient' => $email->recipient_email,
                    'sender_name' => $email->sender_name,
                    'sender_email' => $email->sender_email,
                    'subject' => $email->subject,
                    'body_text' => $email->body_text,
                    'body_html' => $email->body_html,
                    'received_at' => $email->received_at?->toIso8601String(),
                    'attachments_meta' => $email->attachments_meta,
                ]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'synced' => true,
                    'fallback_download' => false,
                    'message' => 'Email berhasil disimpan ke Cloud Sahaja.',
                ];
            }

            return [
                'ok' => false,
                'synced' => false,
                'fallback_download' => true,
                'message' => 'Cloud Sahaja menolak permintaan (HTTP '.$response->status().'). Mengunduh salinan lokal.',
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'synced' => false,
                'fallback_download' => true,
                'message' => 'Cloud Sahaja tidak dapat dijangkau. Mengunduh salinan lokal.',
            ];
        }
    }
}

