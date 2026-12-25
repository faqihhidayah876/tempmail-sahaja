<?php

namespace App\Services;

use App\Models\TempEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MailAiService
{
    public static function cleanTextForAi(TempEmail $email, int $maxChars = 5000): string
    {
        $raw = ! empty(trim((string) $email->body_text))
            ? (string) $email->body_text
            : (string) ($email->body_html ?? '');

        $cleaned = self::stripHtmlAndCss($raw);
        $prefix = $email->subject ? "Subjek: {$email->subject}. " : '';

        return mb_substr(trim($prefix.$cleaned), 0, $maxChars);
    }

    public static function stripHtmlAndCss(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        // Remove style, script, head, noscript, svg, and HTML comments
        $text = preg_replace('/<(style|script|head|noscript|svg)\b[^>]*>.*?<\/\1>/is', ' ', $raw) ?? $raw;
        $text = preg_replace('/<!--.*?-->/s', ' ', $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove leaked CSS rules like @media (...) { ... } or selector { prop: val; }
        $text = preg_replace('/@media[^{]*\{(?:[^{}]*|\{[^{}]*\})*\}/i', ' ', $text) ?? $text;
        $text = preg_replace('/[.#\[][a-zA-Z0-9_\-="\'\]\s,>+~:]+\{[^{}]*\}/', ' ', $text) ?? $text;

        // Normalize whitespace
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function sanitizeAiOutput(string $output): string
    {
        $clean = self::stripHtmlAndCss($output);

        return mb_substr($clean, 0, 2000);
    }

    public static function summarize(TempEmail $email): array
    {
        if (! empty($email->ai_summary)) {
            $cleanCached = self::sanitizeAiOutput($email->ai_summary);
            if ($cleanCached !== $email->ai_summary) {
                $email->update(['ai_summary' => $cleanCached]);
            }

            return [
                'ok' => true,
                'summary' => $cleanCached,
                'cached' => true,
            ];
        }

        $truncated = self::cleanTextForAi($email, 5000);
        $systemPrompt = 'Ringkas email berikut dalam 1–3 kalimat bahasa Indonesia yang jelas dan rapi. Jangan pernah mengeluarkan HTML, CSS, atau kode styling. Jika ada kode OTP/verifikasi, sebutkan kodenya.';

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
                        'prompt' => "{$systemPrompt}\n\n{$truncated}",
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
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
                        $cleanSummary = self::sanitizeAiOutput($summary);
                        $email->update(['ai_summary' => $cleanSummary]);

                        return [
                            'ok' => true,
                            'summary' => $cleanSummary,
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

        // Local clean fallback when AI provider is not configured
        $fallbackSummary = Str::limit($truncated, 260);
        if ($email->otp_code) {
            $fallbackSummary = "Kode OTP terdeteksi: {$email->otp_code}. ".$fallbackSummary;
        }
        $fallbackSummary = self::sanitizeAiOutput($fallbackSummary);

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

        $senderEmail = Str::lower((string) ($email->sender_email ?? ''));
        $bodyHtml = (string) ($email->body_html ?? '');
        $bodyText = (string) ($email->body_text ?? '');
        $cleanText = self::cleanTextForAi($email, 4000);
        $combined = Str::lower($cleanText);

        if (preg_match('/\b(urgent|segera|suspended|ditangguhkan|blokir|blocked|verify your account|verifikasi akun|expired immediately|act now|winner|hadiah)\b/i', $combined)) {
            $score += 25;
            $reasons[] = 'Mengandung kata-kata mendesak/ancaman akun.';
        }

        if (preg_match('/\b(password|kata sandi|credit card|kartu kredit|cvv|rekening|bank account|wallet seed|private key)\b/i', $combined)) {
            $score += 25;
            $reasons[] = 'Meminta informasi sensitif atau kredensial.';
        }

        $extractedUrls = [];
        if (preg_match_all('/https?:\/\/[^\s"\'<>]+/i', $bodyHtml.' '.$bodyText, $urlMatches)) {
            $extractedUrls = array_slice(array_unique($urlMatches[0]), 0, 15);
        }

        foreach ($extractedUrls as $u) {
            if (preg_match('/^https?:\/\/\d{1,3}(?:\.\d{1,3}){3}/i', $u)) {
                $score += 30;
                $reasons[] = 'Mengandung tautan langsung ke alamat IP.';
                break;
            }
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
                $urlSummary = ! empty($extractedUrls) ? ' URLs: '.implode(', ', array_slice($extractedUrls, 0, 5)) : '';
                $resp = Http::timeout(6)
                    ->withHeaders(['Authorization' => "Bearer {$apiKey}", 'Accept' => 'application/json'])
                    ->post($url, [
                        'prompt' => 'Nilai risiko phishing email ini (0-100) dalam 1 kalimat bahasa Indonesia tanpa HTML/CSS: '.mb_substr($cleanText.$urlSummary, 0, 3000),
                    ]);
                if ($resp->status() === 429) {
                    $aiNote = 'Analisis AI dilewati sementara (rate limit), menggunakan hasil heuristik.';
                } elseif ($resp->successful()) {
                    $aiText = $resp->json('reply') ?? $resp->json('content') ?? data_get($resp->json(), 'choices.0.message.content');
                    if (is_string($aiText) && trim($aiText) !== '') {
                        $aiNote = self::sanitizeAiOutput(mb_substr($aiText, 0, 400));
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
