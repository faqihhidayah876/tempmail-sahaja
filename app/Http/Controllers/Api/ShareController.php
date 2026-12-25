<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Models\TempEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ShareController extends Controller
{
    protected function resolveMailbox(string $shareToken): ?Mailbox
    {
        $mailbox = Mailbox::active()
            ->where('share_token', $shareToken)
            ->first();

        if (! $mailbox) {
            return null;
        }

        if ($mailbox->share_expires_at !== null && $mailbox->share_expires_at->isPast()) {
            return null;
        }

        return $mailbox;
    }

    public function show(string $shareToken): View
    {
        $mailbox = $this->resolveMailbox($shareToken);
        abort_if(! $mailbox, 404, 'Share link tidak ditemukan atau sudah kedaluwarsa.');

        $emails = $mailbox->emails()
            ->inbox()
            ->orderByDesc('received_at')
            ->limit(50)
            ->get();

        return view('share', compact('mailbox', 'emails', 'shareToken'));
    }

    public function inbox(string $shareToken): JsonResponse
    {
        $mailbox = $this->resolveMailbox($shareToken);
        if (! $mailbox) {
            return response()->json(['error' => 'share_not_found_or_expired'], 404);
        }

        $emails = $mailbox->emails()
            ->inbox()
            ->orderByDesc('received_at')
            ->limit(50)
            ->get()
            ->map(fn (TempEmail $e) => $e->toListItemArray())
            ->values();

        return response()->json([
            'address' => $mailbox->address,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'share_expires_at' => $mailbox->share_expires_at?->toIso8601String(),
            'read_only' => true,
            'emails' => $emails,
        ]);
    }

    public function email(string $shareToken, $id): JsonResponse
    {
        $mailbox = $this->resolveMailbox($shareToken);
        if (! $mailbox) {
            return response()->json(['error' => 'share_not_found_or_expired'], 404);
        }

        $email = $mailbox->emails()->inbox()->findOrFail($id);

        return response()->json([
            'id' => $email->id,
            'sender_name' => $email->sender_name ?: $email->sender_email ?: 'Unknown',
            'sender_email' => $email->sender_email,
            'subject' => $email->subject ?: '(no subject)',
            'body_html' => $email->body_html,
            'body_text' => $email->body_text,
            'received_at' => $email->received_at?->toIso8601String(),
            'otp_code' => $email->otp_code,
            'label' => $email->label ?: 'inbox',
            'read_only' => true,
        ]);
    }
}

