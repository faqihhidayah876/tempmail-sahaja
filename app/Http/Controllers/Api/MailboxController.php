<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LookupLog;
use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Services\EmailIngestService;
use App\Services\MailboxService;
use App\Services\MailOutboundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MailboxController extends Controller
{
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lifespan' => ['required', 'string', 'in:1h,1d,7d,30d,forever'],
            'visibility' => ['nullable', 'string', 'in:public,private'],
            'pin' => ['nullable', 'string', 'min:4', 'max:16'],
            'burn_after_read' => ['nullable', 'boolean'],
            'prefix_alias' => ['nullable', 'string', 'max:12'],
        ]);

        $isLoggedIn = Auth::check();
        if (! $isLoggedIn && ! in_array($validated['lifespan'], MailboxService::GUEST_LIFESPANS, true)) {
            return response()->json([
                'error' => 'login_required_for_this_lifespan',
                'message' => 'Masuk dengan SAHAJA ID untuk masa aktif lebih lama dan sinkron lintas perangkat.',
            ], 422);
        }

        $mailbox = MailboxService::generate(
            $validated['lifespan'],
            $request->ip(),
            $validated,
            $isLoggedIn ? (int) Auth::id() : null
        );

        return response()->json([
            'id' => $mailbox->id,
            'token' => $mailbox->token,
            'address' => $mailbox->address,
            'local_part' => $mailbox->local_part,
            'lifespan' => $mailbox->lifespan,
            'visibility' => $mailbox->visibility,
            'has_pin' => $mailbox->hasPin(),
            'burn_after_read' => $mailbox->burn_after_read,
            'extended_count' => $mailbox->extended_count,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'created_at' => $mailbox->created_at?->toIso8601String(),
        ], 201);
    }

    public function info(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $unread = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->where('is_read', false)->count();
        $starred = $mailbox->emails()->where('is_deleted', false)->where('is_starred', true)->count();
        $sent = $mailbox->emails()->where('is_deleted', false)->where('is_sent', true)->count();
        $trash = $mailbox->emails()->where('is_deleted', true)->count();
        $total = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->count();
        $otp = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->where('label', 'otp')->count();
        $promo = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->where('label', 'promo')->count();
        $important = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->where('label', 'important')->count();
        $social = $mailbox->emails()->where('is_deleted', false)->where('is_sent', false)->where('label', 'social')->count();

        $shareUrl = null;
        if ($mailbox->share_token && ($mailbox->share_expires_at === null || $mailbox->share_expires_at->isFuture())) {
            $shareUrl = MailboxService::buildShareUrl($mailbox->share_token);
        }

        return response()->json([
            'address' => $mailbox->address,
            'local_part' => $mailbox->local_part,
            'aliases' => is_array($mailbox->aliases) ? $mailbox->aliases : [],
            'lifespan' => $mailbox->lifespan,
            'is_permanent' => (bool) $mailbox->is_permanent,
            'visibility' => $mailbox->visibility,
            'has_pin' => $mailbox->hasPin(),
            'burn_after_read' => $mailbox->burn_after_read,
            'extended_count' => $mailbox->extended_count,
            'max_extend_count' => MailboxService::MAX_EXTEND_COUNT,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'share_url' => $shareUrl,
            'counts' => [
                'unread' => $unread,
                'starred' => $starred,
                'sent' => $sent,
                'trash' => $trash,
                'total' => $total,
                'otp' => $otp,
                'promo' => $promo,
                'important' => $important,
                'social' => $social,
            ],
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:128'],
            'token' => ['nullable', 'string', 'max:64'],
            'pin' => ['nullable', 'string', 'max:32'],
        ]);

        $normalized = Str::lower(trim($validated['address']));
        $localPart = str_contains($normalized, '@') ? explode('@', $normalized, 2)[0] : $normalized;

        $mailbox = MailboxService::findActiveByLocalPartOrAlias($localPart);

        LookupLog::create([
            'ip' => (string) ($request->ip() ?? '0.0.0.0'),
            'address' => mb_substr($normalized, 0, 128),
            'found' => $mailbox !== null,
        ]);

        if (! $mailbox) {
            return response()->json([
                'error' => 'mailbox_not_found_or_expired',
                'message' => 'Mailbox tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        if ($mailbox->isPrivate()) {
            $tokenValid = ! empty($validated['token']) && hash_equals($mailbox->token, (string) $validated['token']);
            $pinValid = ! empty($validated['pin']) && $mailbox->hasPin() && Hash::check((string) $validated['pin'], (string) $mailbox->pin_hash);

            if (! $tokenValid && ! $pinValid) {
                return response()->json([
                    'error' => 'private_mailbox_requires_token_or_pin',
                    'message' => 'Mailbox ini bersifat private. Masukkan PIN atau token untuk membukanya.',
                    'has_pin' => $mailbox->hasPin(),
                ], 403);
            }
        }

        return $this->buildLookupSuccessResponse($mailbox);
    }

    public function verifyPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:128'],
            'pin' => ['required', 'string', 'max:32'],
        ]);

        $normalized = Str::lower(trim($validated['address']));
        $localPart = str_contains($normalized, '@') ? explode('@', $normalized, 2)[0] : $normalized;

        $mailbox = MailboxService::findActiveByLocalPartOrAlias($localPart);

        if (! $mailbox) {
            return response()->json([
                'error' => 'mailbox_not_found_or_expired',
                'message' => 'Mailbox tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        if (! $mailbox->hasPin() || ! Hash::check((string) $validated['pin'], (string) $mailbox->pin_hash)) {
            return response()->json([
                'error' => 'invalid_pin',
                'message' => 'PIN tidak valid.',
            ], 403);
        }

        return $this->buildLookupSuccessResponse($mailbox);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'visibility' => ['nullable', 'string', 'in:public,private'],
            'pin' => ['nullable', 'string', 'min:4', 'max:16'],
            'clear_pin' => ['nullable', 'boolean'],
            'burn_after_read' => ['nullable', 'boolean'],
        ]);

        $updates = [];
        if (array_key_exists('visibility', $validated) && $validated['visibility'] !== null) {
            $updates['visibility'] = $validated['visibility'];
        }
        if (! empty($validated['clear_pin'])) {
            $updates['pin_hash'] = null;
        } elseif (! empty($validated['pin'])) {
            $updates['pin_hash'] = Hash::make($validated['pin']);
        }
        if (array_key_exists('burn_after_read', $validated) && $validated['burn_after_read'] !== null) {
            $updates['burn_after_read'] = (bool) $validated['burn_after_read'];
        }

        if (! empty($updates)) {
            $mailbox->update($updates);
            $mailbox->refresh();
        }

        return response()->json([
            'visibility' => $mailbox->visibility,
            'has_pin' => $mailbox->hasPin(),
            'burn_after_read' => $mailbox->burn_after_read,
        ]);
    }

    public function extend(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'lifespan' => ['required', 'string', 'in:1h,1d,7d,30d'],
        ]);

        try {
            $updated = MailboxService::extend($mailbox, $validated['lifespan']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => 'cannot_extend',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'address' => $updated->address,
            'expires_at' => $updated->expires_at?->toIso8601String(),
            'extended_count' => $updated->extended_count,
            'max_extend_count' => MailboxService::MAX_EXTEND_COUNT,
        ]);
    }

    public function rotate(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $updated = MailboxService::rotate($mailbox);

        return response()->json([
            'token' => $updated->token,
            'address' => $updated->address,
            'local_part' => $updated->local_part,
            'expires_at' => $updated->expires_at?->toIso8601String(),
        ]);
    }

    public function share(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $shareToken = Str::random(40);
        $defaultExp = now()->addHours(24);
        $shareExp = ($mailbox->expires_at && $mailbox->expires_at->lt($defaultExp))
            ? $mailbox->expires_at
            : $defaultExp;

        $mailbox->update([
            'share_token' => $shareToken,
            'share_expires_at' => $shareExp,
        ]);

        $shareUrl = MailboxService::buildShareUrl($shareToken);

        return response()->json([
            'share_token' => $shareToken,
            'share_url' => $shareUrl,
            'share_expires_at' => $shareExp->toIso8601String(),
        ]);
    }

    public function rename(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'local_part' => ['required', 'string', 'max:32'],
        ]);

        try {
            $updated = MailboxService::rename($mailbox, $validated['local_part']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => 'invalid_local_part',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'address' => $updated->address,
            'local_part' => $updated->local_part,
            'aliases' => is_array($updated->aliases) ? $updated->aliases : [],
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        /** @var Mailbox $senderMailbox */
        $senderMailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'to' => ['required', 'string', 'max:1000'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
        ]);

        $rawList = preg_split('/[,;\s]+/', trim($validated['to'])) ?: [];
        $validEmails = array_values(array_unique(array_filter(
            array_map(fn ($e) => Str::lower(trim($e)), $rawList),
            fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)
        )));

        if (empty($validEmails)) {
            return response()->json([
                'error' => 'invalid_recipient',
                'message' => 'Masukkan minimal satu alamat email penerima yang valid.',
            ], 422);
        }

        if (count($validEmails) > MailOutboundService::MAX_RECIPIENTS) {
            return response()->json([
                'error' => 'too_many_recipients',
                'message' => 'Maksimal '.MailOutboundService::MAX_RECIPIENTS.' penerima per pengiriman.',
            ], 422);
        }

        $result = MailOutboundService::sendFromMailbox(
            $senderMailbox,
            $validEmails,
            $validated['subject'],
            $validated['body']
        );

        return response()->json($result, $result['success'] ? 201 : 200);
    }

    public function userMailboxes(): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $user = Auth::user();
        MailboxService::ensurePermanentMailboxForUser($user);

        $mailboxes = Mailbox::where('user_id', $user->id)
            ->withCount([
                'emails as unread_count' => function ($q) {
                    $q->where('is_deleted', false)->where('is_sent', false)->where('is_read', false);
                },
                'emails as total_count' => function ($q) {
                    $q->where('is_deleted', false)->where('is_sent', false);
                },
            ])
            ->orderByDesc('is_permanent')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(function (Mailbox $m) {
                return [
                    'id' => $m->id,
                    'token' => $m->token,
                    'address' => $m->address,
                    'local_part' => $m->local_part,
                    'lifespan' => $m->lifespan,
                    'is_permanent' => (bool) $m->is_permanent,
                    'visibility' => $m->visibility,
                    'expires_at' => $m->expires_at?->toIso8601String(),
                    'created_at' => $m->created_at?->toIso8601String(),
                    'is_expired' => $m->isExpired(),
                    'unread' => (int) ($m->unread_count ?? 0),
                    'total' => (int) ($m->total_count ?? 0),
                ];
            })
            ->values();

        return response()->json(['mailboxes' => $mailboxes]);
    }

    public function claim(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $validated = $request->validate([
            'tokens' => ['required', 'array', 'max:50'],
            'tokens.*' => ['string', 'max:64'],
        ]);

        $claimed = [];
        foreach (array_unique($validated['tokens']) as $token) {
            $mailbox = Mailbox::where('token', $token)
                ->whereNull('user_id')
                ->first();

            if ($mailbox && ! $mailbox->isExpired()) {
                $mailbox->update(['user_id' => Auth::id()]);
                $claimed[] = [
                    'token' => $mailbox->token,
                    'address' => $mailbox->address,
                ];
            }
        }

        return response()->json(['claimed' => $claimed]);
    }

    public function destroyUserMailbox(Mailbox $mailbox): Response|JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        if ((int) $mailbox->user_id !== (int) Auth::id()) {
            return response()->json(['error' => 'forbidden'], 403);
        }

        if ($mailbox->is_permanent) {
            return response()->json([
                'error' => 'cannot_delete_permanent_mailbox',
                'message' => 'Mailbox permanen akun SAHAJA ID tidak dapat dihapus.',
            ], 422);
        }

        MailboxService::cleanupAttachmentsForMailbox($mailbox->id);
        $mailbox->delete();

        return response()->noContent();
    }

    public function sendInternal(Request $request): JsonResponse
    {
        /** @var Mailbox $senderMailbox */
        $senderMailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'to_address' => ['required', 'string', 'max:128'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:100000'],
        ]);

        $normalized = Str::lower(trim($validated['to_address']));
        $domain = Str::lower((string) config('tempmail.domain', 'sahaja-ai.my.id'));
        if (! str_ends_with($normalized, '@'.$domain)) {
            return response()->json([
                'error' => 'invalid_domain',
                'message' => "Pengiriman internal hanya diperbolehkan ke alamat @{$domain}.",
            ], 422);
        }

        $targetMailbox = Mailbox::active()->where('address', $normalized)->first();
        if (! $targetMailbox) {
            return response()->json([
                'error' => 'recipient_not_found',
                'message' => 'Mailbox tujuan tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        $bodyText = mb_substr($validated['body'], 0, 100000);
        $sizeKb = max(1, (int) ceil(strlen($bodyText) / 1024));
        $otpCode = EmailIngestService::extractOtp($validated['subject'].' '.$bodyText);

        $email = TempEmail::create([
            'mailbox_id' => $targetMailbox->id,
            'sender_name' => $senderMailbox->address,
            'sender_email' => $senderMailbox->address,
            'recipient_email' => $targetMailbox->address,
            'subject' => mb_substr($validated['subject'], 0, 500),
            'thread_id' => EmailIngestService::computeThreadId($validated['subject'], $targetMailbox->local_part),
            'otp_code' => $otpCode,
            'label' => $otpCode ? 'otp' : 'inbox',
            'body_html' => null,
            'body_text' => $bodyText,
            'size_kb' => min($sizeKb, 5000),
            'is_admin_message' => false,
            'is_internal' => true,
            'is_read' => false,
            'is_starred' => false,
            'is_deleted' => false,
            'received_at' => now(),
        ]);

        return response()->json([
            'id' => $email->id,
            'to' => $targetMailbox->address,
            'message' => 'Pesan internal berhasil dikirim.',
        ], 201);
    }

    protected function buildLookupSuccessResponse(Mailbox $mailbox): JsonResponse
    {
        $updates = ['lookup_count' => $mailbox->lookup_count + 1];
        if ($mailbox->last_accessed_at === null || $mailbox->last_accessed_at->lt(now()->subMinute())) {
            $updates['last_accessed_at'] = now();
        }
        $mailbox->update($updates);

        $emails = $mailbox->emails()
            ->inbox()
            ->orderByDesc('received_at')
            ->limit(50)
            ->get()
            ->map(fn (TempEmail $e) => $e->toListItemArray())
            ->values();

        return response()->json([
            'token' => $mailbox->token,
            'address' => $mailbox->address,
            'local_part' => $mailbox->local_part,
            'lifespan' => $mailbox->lifespan,
            'visibility' => $mailbox->visibility,
            'has_pin' => $mailbox->hasPin(),
            'burn_after_read' => $mailbox->burn_after_read,
            'extended_count' => $mailbox->extended_count,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'created_at' => $mailbox->created_at?->toIso8601String(),
            'emails' => $emails,
        ]);
    }
}
