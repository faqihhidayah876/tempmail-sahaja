<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TempEmail;
use App\Models\User;
use App\Services\EmailIngestService;
use App\Services\MailboxService;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class InternalMailController extends Controller
{
    public function ensurePermanentMailbox(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-z0-9]([a-z0-9._-]{1,28}[a-z0-9])?$/'],
            'sahaja_user_id' => ['required', 'string', 'max:64'],
            'sahaja_email' => ['nullable', 'email', 'max:191'],
            'name' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'string', 'max:500'],
        ]);

        $username = Str::lower(trim($validated['username']));
        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');
        $sahajaEmail = Str::lower(trim((string) ($validated['sahaja_email'] ?? ($username.'@'.$domain))));
        $providerUserId = trim((string) $validated['sahaja_user_id']);

        $user = User::where('provider', 'sahaja_id')
            ->where('provider_user_id', $providerUserId)
            ->first();

        if (! $user) {
            $user = User::where('sahaja_email', $sahajaEmail)->first();
        }

        if (! $user) {
            $email = User::where('email', $sahajaEmail)->exists()
                ? 'sso_'.$providerUserId.'_'.Str::lower(Str::random(4)).'@'.$domain
                : $sahajaEmail;

            $user = User::create([
                'name' => trim((string) ($validated['name'] ?? $username)),
                'username' => $username,
                'sahaja_email' => $sahajaEmail,
                'email' => $email,
                'provider' => 'sahaja_id',
                'provider_user_id' => $providerUserId,
                'avatar' => $validated['avatar'] ?? null,
                'password' => Hash::make(Str::random(64)),
                'is_admin' => false,
            ]);
        } else {
            $updates = [];
            if (empty($user->username)) {
                $updates['username'] = $username;
            }
            if (empty($user->sahaja_email)) {
                $updates['sahaja_email'] = $sahajaEmail;
            }
            if (! empty($validated['name']) && empty($user->name)) {
                $updates['name'] = trim((string) $validated['name']);
            }
            if (! empty($validated['avatar'])) {
                $updates['avatar'] = mb_substr((string) $validated['avatar'], 0, 500);
            }
            if (! empty($updates)) {
                $user->update($updates);
            }
        }

        $provisioned = MailboxService::ensurePermanentMailbox($user, $request->ip());

        if ($provisioned['conflict'] || ! $provisioned['mailbox']) {
            return response()->json([
                'ok' => false,
                'error' => 'mailbox_conflict',
                'message' => 'Alamat mailbox sudah dimiliki pengguna lain.',
            ], 409);
        }

        $mailbox = $provisioned['mailbox'];

        return response()->json([
            'ok' => true,
            'mailbox_id' => $mailbox->id,
            'address' => $mailbox->address,
            'local_part' => $mailbox->local_part,
            'created' => $provisioned['created'],
        ]);
    }

    public function notify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'email', 'max:128'],
            'sender_name' => ['nullable', 'string', 'max:255'],
            'sender_email' => ['nullable', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:500'],
            'body_text' => ['nullable', 'string', 'max:20000'],
            'body_html' => ['nullable', 'string', 'max:200000'],
            'is_admin_message' => ['nullable', 'boolean'],
            'label' => ['nullable', 'string', 'in:otp,promo,important,social,inbox'],
        ]);

        if (empty($validated['body_text']) && empty($validated['body_html'])) {
            return response()->json([
                'ok' => false,
                'error' => 'empty_body',
                'message' => 'Minimal salah satu dari body_text atau body_html wajib diisi.',
            ], 422);
        }

        $to = Str::lower(trim($validated['to']));
        $parts = explode('@', $to, 2);
        $localPart = $parts[0] ?? '';
        $toDomain = Str::lower($parts[1] ?? '');
        $expectedDomain = Str::lower((string) config('tempmail.domain', 'sahaja-ai.my.id'));

        $mailbox = MailboxService::findActiveByLocalPartOrAlias($localPart);

        if (! $mailbox && $toDomain === $expectedDomain && preg_match('/^[a-z0-9]([a-z0-9._-]{1,28}[a-z0-9])?$/', $localPart)) {
            $user = User::where('username', $localPart)
                ->orWhere('sahaja_email', $to)
                ->first();

            if ($user) {
                $provisioned = MailboxService::ensurePermanentMailbox($user, $request->ip());
                $mailbox = $provisioned['mailbox'];
            }
        }

        if (! $mailbox) {
            return response()->json([
                'ok' => false,
                'error' => 'mailbox_not_found',
                'message' => 'Mailbox tujuan tidak ditemukan.',
            ], 404);
        }

        $bodyText = isset($validated['body_text']) ? mb_substr((string) $validated['body_text'], 0, 20000) : null;
        $bodyHtml = isset($validated['body_html']) ? mb_substr((string) $validated['body_html'], 0, 200000) : null;
        $sizeKb = max(1, min(5000, (int) ceil((strlen((string) ($bodyText ?? '')) + strlen((string) ($bodyHtml ?? ''))) / 1024)));

        $plainForOtp = trim($validated['subject'].' '.($bodyText ?: strip_tags((string) ($bodyHtml ?? ''))));
        $otpCode = EmailIngestService::extractOtp($plainForOtp);

        $senderName = trim((string) ($validated['sender_name'] ?? config('tempmail.internal.store_sender_name', 'SAHAJA Store Admin')));
        $senderEmail = trim((string) ($validated['sender_email'] ?? config('tempmail.internal.store_sender_email', 'store@sahaja-ai.my.id')));

        $email = TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_name' => $senderName,
            'sender_email' => $senderEmail,
            'recipient_email' => $to,
            'subject' => trim(mb_substr($validated['subject'], 0, 500)),
            'thread_id' => EmailIngestService::computeThreadId($validated['subject'], $mailbox->local_part),
            'otp_code' => $otpCode,
            'label' => $validated['label'] ?? 'important',
            'body_html' => $bodyHtml,
            'body_text' => $bodyText,
            'size_kb' => $sizeKb,
            'is_admin_message' => (bool) ($validated['is_admin_message'] ?? true),
            'is_internal' => true,
            'is_sent' => false,
            'delivery_status' => 'received',
            'is_read' => false,
            'is_starred' => false,
            'is_deleted' => false,
            'received_at' => now(),
        ]);

        if ($mailbox->telegram_chat_id) {
            try {
                TelegramBotService::sendMessage(
                    (string) $mailbox->telegram_chat_id,
                    "[{$senderName}] {$email->subject}\nUntuk: {$mailbox->address}"
                );
            } catch (Throwable) {
                // non-blocking
            }
        }

        return response()->json([
            'ok' => true,
            'email_id' => $email->id,
            'mailbox_address' => $mailbox->address,
        ], 201);
    }
}

