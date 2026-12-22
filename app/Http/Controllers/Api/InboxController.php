<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Models\TempEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InboxController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $folder = (string) $request->query('folder', 'inbox');
        if (! in_array($folder, ['inbox', 'starred', 'trash'], true)) {
            $folder = 'inbox';
        }

        $search = trim((string) $request->query('search', ''));

        $query = TempEmail::where('mailbox_id', $mailbox->id);

        if ($folder === 'inbox') {
            $query->inbox();
        } elseif ($folder === 'starred') {
            $query->starred();
        } else {
            $query->trash();
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('subject', 'like', $like)
                    ->orWhere('sender_email', 'like', $like)
                    ->orWhere('sender_name', 'like', $like);
            });
        }

        $emails = $query->orderByDesc('received_at')
            ->limit(100)
            ->get();

        return response()->json([
            'emails' => $emails->map(fn (TempEmail $email) => $email->toListItemArray())->values(),
        ]);
    }

    public function show(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);

        if (! $email->is_read) {
            $email->update(['is_read' => true]);
        }

        return response()->json([
            'id' => $email->id,
            'sender_name' => $email->sender_name ?: $email->sender_email ?: 'Unknown',
            'sender_email' => $email->sender_email,
            'subject' => $email->subject ?: '(no subject)',
            'body_html' => $email->body_html,
            'body_text' => $email->body_text,
            'received_at' => $email->received_at?->toIso8601String(),
            'is_read' => true,
            'is_starred' => $email->is_starred,
            'is_admin_message' => $email->is_admin_message,
            'is_deleted' => $email->is_deleted,
        ]);
    }

    public function toggleStar(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $email->update(['is_starred' => ! $email->is_starred]);

        return response()->json([
            'id' => $email->id,
            'is_starred' => $email->is_starred,
        ]);
    }

    public function markRead(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        if (! $email->is_read) {
            $email->update(['is_read' => true]);
        }

        return response()->json([
            'id' => $email->id,
            'is_read' => true,
        ]);
    }

    public function softDelete(Request $request, $id): Response
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $email->update([
            'is_deleted' => true,
            'deleted_at' => now(),
        ]);

        return response()->noContent();
    }

    public function restore(Request $request, $id): Response
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $email->update([
            'is_deleted' => false,
            'deleted_at' => null,
        ]);

        return response()->noContent();
    }

    public function forceDelete(Request $request, $id): Response
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $email->delete();

        return response()->noContent();
    }

    public function emptyTrash(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $deleted = TempEmail::where('mailbox_id', $mailbox->id)
            ->where('is_deleted', true)
            ->delete();

        return response()->json([
            'deleted' => $deleted,
        ]);
    }
}

