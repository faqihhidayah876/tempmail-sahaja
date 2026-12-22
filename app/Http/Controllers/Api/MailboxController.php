<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Services\MailboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MailboxController extends Controller
{
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lifespan' => ['required', 'string', 'in:1h,1d,7d,30d,forever'],
        ]);

        $mailbox = MailboxService::generate($validated['lifespan'], $request->ip());

        return response()->json([
            'token' => $mailbox->token,
            'address' => $mailbox->address,
            'local_part' => $mailbox->local_part,
            'lifespan' => $mailbox->lifespan,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'created_at' => $mailbox->created_at?->toIso8601String(),
        ], 201);
    }

    public function info(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $unread = $mailbox->emails()->where('is_deleted', false)->where('is_read', false)->count();
        $starred = $mailbox->emails()->where('is_deleted', false)->where('is_starred', true)->count();
        $trash = $mailbox->emails()->where('is_deleted', true)->count();
        $total = $mailbox->emails()->where('is_deleted', false)->count();

        return response()->json([
            'address' => $mailbox->address,
            'lifespan' => $mailbox->lifespan,
            'expires_at' => $mailbox->expires_at?->toIso8601String(),
            'counts' => [
                'unread' => $unread,
                'starred' => $starred,
                'trash' => $trash,
                'total' => $total,
            ],
        ]);
    }
}

