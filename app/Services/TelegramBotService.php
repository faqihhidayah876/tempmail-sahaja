<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TelegramBotService
{
    public static function handleUpdate(array $update): array
    {
        $message = $update['message'] ?? null;
        if (! is_array($message) || empty($message['chat']['id'])) {
            return ['handled' => false, 'reply' => null];
        }

        $chatId = (string) $message['chat']['id'];
        $text = trim((string) ($message['text'] ?? ''));

        if ($text === '') {
            return ['handled' => false, 'reply' => null];
        }

        $parts = preg_split('/\s+/', $text);
        $command = Str::lower((string) ($parts[0] ?? ''));
        $arg = trim((string) ($parts[1] ?? ''));

        if (str_starts_with($command, '/tempmail')) {
            $lifespan = in_array($arg, MailboxService::VALID_LIFESPANS, true) ? $arg : '1d';
            $mailbox = MailboxService::generate($lifespan, null, [
                'telegram_chat_id' => $chatId,
            ]);

            $expiry = $mailbox->expires_at ? $mailbox->expires_at->format('d M Y H:i') : 'Selamanya';
            $reply = "Mailbox baru dibuat!\nAlamat: {$mailbox->address}\nMasa aktif: {$lifespan} (Exp: {$expiry})\nNotifikasi OTP otomatis aktif untuk chat ini.";

            self::sendMessage($chatId, $reply);

            return ['handled' => true, 'reply' => $reply, 'address' => $mailbox->address];
        }

        if (str_starts_with($command, '/inbox')) {
            if ($arg === '') {
                $reply = 'Gunakan format: /inbox alamat@sahaja-ai.my.id';
                self::sendMessage($chatId, $reply);

                return ['handled' => true, 'reply' => $reply];
            }

            $mailbox = self::findAccessibleMailbox($arg, $chatId);
            if (! $mailbox) {
                $reply = "Mailbox {$arg} tidak ditemukan, kedaluwarsa, atau bersifat private.";
                self::sendMessage($chatId, $reply);

                return ['handled' => true, 'reply' => $reply];
            }

            $emails = $mailbox->emails()->inbox()->orderByDesc('received_at')->limit(5)->get();
            if ($emails->isEmpty()) {
                $reply = "Inbox {$mailbox->address} masih kosong.";
            } else {
                $lines = ["5 email terbaru untuk {$mailbox->address}:"];
                foreach ($emails as $idx => $e) {
                    $otpTag = $e->otp_code ? " [OTP: {$e->otp_code}]" : '';
                    $lines[] = ($idx + 1).". {$e->subject} ({$e->sender_email}){$otpTag}";
                }
                $reply = implode("\n", $lines);
            }

            self::sendMessage($chatId, $reply);

            return ['handled' => true, 'reply' => $reply];
        }

        if (str_starts_with($command, '/otp')) {
            if ($arg === '') {
                $reply = 'Gunakan format: /otp alamat@sahaja-ai.my.id';
                self::sendMessage($chatId, $reply);

                return ['handled' => true, 'reply' => $reply];
            }

            $mailbox = self::findAccessibleMailbox($arg, $chatId);
            if (! $mailbox) {
                $reply = "Mailbox {$arg} tidak ditemukan, kedaluwarsa, atau bersifat private.";
                self::sendMessage($chatId, $reply);

                return ['handled' => true, 'reply' => $reply];
            }

            $latestOtp = $mailbox->emails()->inbox()->whereNotNull('otp_code')->orderByDesc('received_at')->first();
            $reply = $latestOtp
                ? "OTP terbaru untuk {$mailbox->address}: {$latestOtp->otp_code}\nDari: {$latestOtp->sender_email}\nSubjek: {$latestOtp->subject}"
                : "Belum ada kode OTP untuk {$mailbox->address}.";

            self::sendMessage($chatId, $reply);

            return ['handled' => true, 'reply' => $reply];
        }

        return ['handled' => false, 'reply' => null];
    }

    protected static function findAccessibleMailbox(string $address, string $chatId): ?Mailbox
    {
        $normalized = Str::lower(trim($address));
        $localPart = str_contains($normalized, '@') ? explode('@', $normalized, 2)[0] : $normalized;

        $mailbox = Mailbox::active()
            ->where(function ($q) use ($normalized, $localPart) {
                $q->where('address', $normalized)->orWhere('local_part', $localPart);
            })
            ->first();

        if (! $mailbox) {
            return null;
        }

        if ($mailbox->isPrivate() && $mailbox->telegram_chat_id !== $chatId) {
            return null;
        }

        return $mailbox;
    }

    public static function notifyOtp(Mailbox $mailbox, TempEmail $email): void
    {
        if (! $mailbox->telegram_chat_id || ! $email->otp_code) {
            return;
        }

        $text = "OTP Baru di SAHAJA Mail\nMailbox: {$mailbox->address}\nKode OTP: {$email->otp_code}\nDari: {$email->sender_email}\nSubjek: {$email->subject}";
        self::sendMessage($mailbox->telegram_chat_id, $text);
    }

    public static function sendMessage(string $chatId, string $text): bool
    {
        $token = (string) config('tempmail.suite.telegram.bot_token', '');
        if ($token === '') {
            return false;
        }

        try {
            $resp = Http::timeout(4)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => mb_substr($text, 0, 4000),
            ]);

            return $resp->successful();
        } catch (Throwable) {
            return false;
        }
    }
}

