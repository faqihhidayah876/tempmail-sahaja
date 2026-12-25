<?php

namespace App\Services;

use App\Models\TempEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MailAiService
{
    public static function summarize(TempEmail $email): array
    {
        if (! empty($email->ai_summary)) {
            return [
                'ok' => true,
                'summary' => $email->ai_summary,
                'cached' => true,
            ];
        }

        $plain = trim(($email->subject ? "Subject: {$email->subject}\n\n" : '').($email->body_text ?: strip_tags((string) ($email->body_html ?? ''))));
        $truncated = mb_substr(preg_replace('/\s+/', ' ', $plain) ?? '', 0, 8000);

        $url = (string) config('tempmail.suite.ai.url', '');
        $apiKey = (string) config('tempmail.suite.ai.api_key', '');

        if ($url !== '' && $apiKey !== '') {
            try {
                $response = Http::timeout(8)
                    ->withHeaders([
                        'Authorization' => "Bearer {$apiKey}",
                        'Accept' => 'application/json',
                    ])
                    ->post($url, [
                        'prompt' => "Ringkas email berikut dalam bahasa Indonesia secara singkat (maks 3 poin):\n\n{$truncated}",
                        'messages' => [
                            ['role' => 'system', 'content' => 'Ringkas email secara singkat, jelas, dan aman dalam bahasa Indonesia.'],
                            ['role' => 'user', 'content' => $truncated],
                        ],
                    ]);

                if ($response->status() === 429) {
                    return [
                        'ok' => false,
                        'summary' => null,
                        'message' => 'Layanan AI sedang sibuk (rate limit). Silakan coba beberapa saat lagi.',
                    ];
                }

                if ($response->successful()) {
                    $json = $response->json();
                    $summary = $json['summary']
                        ?? $json['reply']
                        ?? $json['content']
                        ?? data_get($json, 'choices.0.message.content');

                    if (is_string($summary) && trim($summary) !== '') {
                        $summary = trim(mb_substr($summary, 0, 2000));
                        $email->update(['ai_summary' => $summary]);

                        return [
                            'ok' => true,
                            'summary' => $summary,
                            'cached' => false,
                        ];
                    }
                }

                return [
                    'ok' => false,
                    'summary' => null,
                    'message' => 'Layanan AI sementara tidak merespons. Silakan coba lagi nanti.',
                ];
            } catch (Throwable) {
                return [
                    'ok' => false,
                    'summary' => null,
                    'message' => 'Gagal menghubungi layanan SAHAJA AI (timeout/jaringan).',
                ];
            }
        }

        // Local lightweight fallback when AI provider is not yet configured
        $fallbackSummary = Str::limit($truncated, 260);
        if ($email->otp_code) {
            $fallbackSummary = "Kode OTP terdeteksi: {$email->otp_code}. ".$fallbackSummary;
        }

        return [
            'ok' => true,
            'summary' => $fallbackSummary,
            'fallback' => true,
            'message' => 'Ringkasan lokal cepat (AI_PROVIDER_URL belum dikonfigurasi).',
        ];
    }

    public static function checkPhishing(TempEmail $email): array
    {
        $score = 0;
        $reasons = [];

        $subject = (string) ($email->subject ?? '');
        $senderEmail = Str::lower((string) ($email->sender_email ?? ''));
        $bodyText = (string) ($email->body_text ?? '');
        $bodyHtml = (string) ($email->body_html ?? '');
        $combined = Str::lower($subject.' '.$bodyText.' '.strip_tags($bodyHtml));

        if (preg_match('/\b(urgent|segera|suspended|ditangguhkan|blokir|blocked|verify your account|verifikasi akun|expired immediately|act now|winner|hadiah)\b/i', $combined)) {
            $score += 25;
            $reasons[] = 'Mengandung kata-kata mendesak/ancaman akun.';
        }

        if (preg_match('/\b(password|kata sandi|credit card|kartu kredit|cvv|rekening|bank account|wallet seed|private key)\b/i', $combined)) {
            $score += 25;
            $reasons[] = 'Meminta informasi sensitif atau kredensial.';
        }

        if (preg_match('/https?:\/\/\d{1,3}(?:\.\d{1,3}){3}/i', $bodyHtml.' '.$bodyText)) {
            $score += 30;
            $reasons[] = 'Mengandung tautan langsung ke alamat IP.';
        }

        if ($bodyHtml !== '' && preg_match_all('/<a[^>]+href=["\'](https?:\/\/[^"\']+)["\'][^>]*>(.*?)<\/a>/is', $bodyHtml, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $hrefHost = parse_url($m[1], PHP_URL_HOST);
                $anchorText = trim(strip_tags($m[2]));
                if (preg_match('/https?:\/\/([a-z0-9.-]+)/i', $anchorText, $textUrl)) {
                    if ($hrefHost && Str::lower($hrefHost) !== Str::lower($textUrl[1])) {
                        $score += 35;
                        $reasons[] = 'Tautan terlihat berbeda dengan URL tujuan sebenarnya.';
                        break;
                    }
                }
            }
        }

        if (preg_match('/\.(ru|tk|ml|ga|cf|gq|xyz|top)$/i', explode('@', $senderEmail)[1] ?? '')) {
            $score += 15;
            $reasons[] = 'Domain pengirim menggunakan TLD yang sering dipakai spam.';
        }

        if ($email->is_admin_message || $email->is_internal) {
            $score = 0;
            $reasons = ['Pesan internal SAHAJA Mail.'];
        }

        $score = max(0, min(100, $score));
        if (empty($reasons)) {
            $reasons[] = 'Tidak ditemukan pola phishing mencolok secara heuristik.';
        }

        $aiNote = null;
        $url = (string) config('tempmail.suite.ai.url', '');
        $apiKey = (string) config('tempmail.suite.ai.api_key', '');
        if ($url !== '' && $apiKey !== '' && ! $email->is_admin_message) {
            try {
                $resp = Http::timeout(6)
                    ->withHeaders(['Authorization' => "Bearer {$apiKey}", 'Accept' => 'application/json'])
                    ->post($url, [
                        'prompt' => 'Nilai risiko phishing email ini (0-100) dan alasan 1 kalimat: '.mb_substr($combined, 0, 3000),
                    ]);
                if ($resp->status() === 429) {
                    $aiNote = 'Analisis AI dilewati sementara (rate limit), menggunakan hasil heuristik.';
                } elseif ($resp->successful()) {
                    $aiText = $resp->json('reply') ?? $resp->json('content') ?? data_get($resp->json(), 'choices.0.message.content');
                    if (is_string($aiText) && trim($aiText) !== '') {
                        $aiNote = trim(mb_substr($aiText, 0, 400));
                    }
                }
            } catch (Throwable) {
                $aiNote = 'Analisis AI tidak tersedia sementara, menggunakan hasil heuristik.';
            }
        }

        $email->update(['phishing_score' => $score]);

        $level = $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low');

        return [
            'ok' => true,
            'score' => $score,
            'level' => $level,
            'reasons' => $reasons,
            'ai_note' => $aiNote,
        ];
    }
}

