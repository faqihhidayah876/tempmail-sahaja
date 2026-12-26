<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Services\CloudSahajaService;
use App\Services\MailAiService;
use App\Services\MailboxService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InboxController extends Controller
{
    public const VALID_FOLDERS = ['inbox', 'sent', 'starred', 'trash', 'otp', 'promo', 'important', 'social'];

    public function list(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $folder = (string) $request->query('folder', 'inbox');
        if (! in_array($folder, self::VALID_FOLDERS, true)) {
            $folder = 'inbox';
        }

        $query = TempEmail::where('mailbox_id', $mailbox->id);

        if ($folder === 'inbox') {
            $query->inbox();
        } elseif ($folder === 'sent') {
            $query->sent();
        } elseif ($folder === 'starred') {
            $query->starred();
        } elseif ($folder === 'trash') {
            $query->trash();
        } else {
            $query->inbox()->where('label', $folder);
        }

        // Parse advanced search operators from ?search=...
        $rawSearch = trim((string) $request->query('search', ''));
        $parsed = $this->parseSearchQuery($rawSearch);

        $fromFilter = trim((string) $request->query('from', $parsed['from'] ?? ''));
        $subjectFilter = trim((string) $request->query('subject', $parsed['subject'] ?? ''));
        $hasAttachment = $request->boolean('has_attachment') || ! empty($parsed['has_attachment']);
        $dateFrom = trim((string) $request->query('date_from', $parsed['after'] ?? ''));
        $dateTo = trim((string) $request->query('date_to', $parsed['before'] ?? ''));
        $freeText = $parsed['text'];

        if ($fromFilter !== '') {
            $like = '%'.$fromFilter.'%';
            $query->where(function ($q) use ($like) {
                $q->where('sender_email', 'like', $like)
                    ->orWhere('sender_name', 'like', $like);
            });
        }

        if ($subjectFilter !== '') {
            $query->where('subject', 'like', '%'.$subjectFilter.'%');
        }

        if ($hasAttachment) {
            $query->whereNotNull('attachments_meta')->where('attachments_meta', '!=', '[]');
        }

        if ($dateFrom !== '') {
            try {
                $query->where('received_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            } catch (Throwable) {
                // ignore malformed date
            }
        }

        if ($dateTo !== '') {
            try {
                $query->where('received_at', '<=', Carbon::parse($dateTo)->endOfDay());
            } catch (Throwable) {
                // ignore malformed date
            }
        }

        if ($freeText !== '') {
            $like = '%'.$freeText.'%';
            $query->where(function ($q) use ($like) {
                $q->where('subject', 'like', $like)
                    ->orWhere('sender_email', 'like', $like)
                    ->orWhere('sender_name', 'like', $like)
                    ->orWhere('otp_code', 'like', $like);
            });
        }

        $emails = $query->orderByDesc('received_at')
            ->limit(100)
            ->get();

        if ($request->boolean('group_threads')) {
            $grouped = $emails->groupBy(fn (TempEmail $e) => $e->thread_id ?: 'single_'.$e->id)
                ->map(function ($items) {
                    /** @var TempEmail $latest */
                    $latest = $items->first();
                    $arr = $latest->toListItemArray();
                    $arr['thread_count'] = $items->count();

                    return $arr;
                })
                ->values();

            return response()->json(['emails' => $grouped]);
        }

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

        $attachments = [];
        if (is_array($email->attachments_meta)) {
            foreach ($email->attachments_meta as $idx => $att) {
                $attachments[] = [
                    'index' => $idx,
                    'name' => $att['name'] ?? 'attachment',
                    'size_kb' => (int) ($att['size_kb'] ?? 0),
                    'mime' => $att['mime'] ?? 'application/octet-stream',
                    'downloadable' => ! empty($att['stored_path']) && Storage::disk('local')->exists($att['stored_path']),
                ];
            }
        }

        return response()->json([
            'id' => $email->id,
            'sender_name' => $email->sender_name ?: $email->sender_email ?: 'Unknown',
            'sender_email' => $email->sender_email,
            'recipient_email' => $email->recipient_email,
            'subject' => $email->subject ?: '(no subject)',
            'body_html' => $email->body_html,
            'body_text' => $email->body_text,
            'received_at' => $email->received_at?->toIso8601String(),
            'is_read' => true,
            'is_starred' => $email->is_starred,
            'is_admin_message' => $email->is_admin_message,
            'is_internal' => $email->is_internal,
            'is_sent' => $email->is_sent,
            'delivery_status' => $email->delivery_status ?: 'received',
            'delivery_error' => $email->delivery_error,
            'is_deleted' => $email->is_deleted,
            'otp_code' => $email->otp_code,
            'label' => $email->label ?: 'inbox',
            'thread_id' => $email->thread_id,
            'attachments' => $attachments,
            'phishing_score' => $email->phishing_score,
            'ai_summary' => $email->ai_summary,
            'burn_after_read' => $mailbox->burn_after_read,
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
        MailboxService::cleanupAttachmentsForEmail($email);
        $email->delete();

        return response()->noContent();
    }

    public function burn(Request $request, $id): Response
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        MailboxService::cleanupAttachmentsForEmail($email);
        $email->delete();

        return response()->noContent();
    }

    public function emptyTrash(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $trashEmails = TempEmail::where('mailbox_id', $mailbox->id)
            ->where('is_deleted', true)
            ->get();

        foreach ($trashEmails as $email) {
            MailboxService::cleanupAttachmentsForEmail($email);
        }

        $deleted = $trashEmails->isNotEmpty()
            ? TempEmail::whereIn('id', $trashEmails->pluck('id'))->delete()
            : 0;

        return response()->json([
            'deleted' => $deleted,
        ]);
    }

    public function bulk(Request $request): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:mark_read,mark_unread,star,unstar,delete,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $query = TempEmail::where('mailbox_id', $mailbox->id)
            ->whereIn('id', $validated['ids']);

        $affected = match ($validated['action']) {
            'mark_read' => $query->update(['is_read' => true]),
            'mark_unread' => $query->update(['is_read' => false]),
            'star' => $query->update(['is_starred' => true]),
            'unstar' => $query->update(['is_starred' => false]),
            'delete' => $query->update(['is_deleted' => true, 'deleted_at' => now()]),
            'restore' => $query->update(['is_deleted' => false, 'deleted_at' => null]),
            'force_delete' => (function () use ($query) {
                $emails = $query->get();
                foreach ($emails as $email) {
                    MailboxService::cleanupAttachmentsForEmail($email);
                }

                return $emails->isNotEmpty() ? TempEmail::whereIn('id', $emails->pluck('id'))->delete() : 0;
            })(),
        };

        return response()->json([
            'action' => $validated['action'],
            'affected' => $affected,
        ]);
    }

    public function downloadAttachment(Request $request, $id, $index): StreamedResponse|JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $attachments = is_array($email->attachments_meta) ? $email->attachments_meta : [];
        $idx = (int) $index;

        if (! isset($attachments[$idx]) || empty($attachments[$idx]['stored_path'])) {
            return response()->json(['error' => 'attachment_not_found'], 404);
        }

        $path = $attachments[$idx]['stored_path'];
        if (! Storage::disk('local')->exists($path)) {
            return response()->json(['error' => 'attachment_missing'], 404);
        }

        $filename = $attachments[$idx]['name'] ?? 'attachment';
        $mime = $attachments[$idx]['mime'] ?? 'application/octet-stream';

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function aiSummarize(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);

        return response()->json(MailAiService::summarize($email));
    }

    public function aiPhishing(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);

        return response()->json(MailAiService::checkPhishing($email));
    }

    public function saveToCloud(Request $request, $id): JsonResponse
    {
        /** @var Mailbox $mailbox */
        $mailbox = $request->attributes->get('mailbox');

        if (! Auth::check()) {
            return response()->json([
                'ok' => false,
                'error' => 'login_required',
                'message' => 'Masuk dengan SAHAJA ID untuk menyimpan ke Cloud Sahaja.',
            ], 401);
        }

        $email = TempEmail::where('mailbox_id', $mailbox->id)->findOrFail($id);
        $result = CloudSahajaService::saveEmailToCloud(Auth::user(), $email, $mailbox);
        $statusCode = (int) ($result['status_code'] ?? ($result['ok'] ? 200 : 422));
        unset($result['status_code']);

        return response()->json($result, $statusCode);
    }

    /**
     * @return array{from: ?string, subject: ?string, has_attachment: bool, after: ?string, before: ?string, text: string}
     */
    protected function parseSearchQuery(string $raw): array
    {
        $result = [
            'from' => null,
            'subject' => null,
            'has_attachment' => false,
            'after' => null,
            'before' => null,
            'text' => '',
        ];

        if ($raw === '') {
            return $result;
        }

        $remaining = preg_replace_callback('/\b(from|subject|has|after|before):("([^"]+)"|(\S+))/i', function ($m) use (&$result) {
            $key = strtolower($m[1]);
            $val = $m[3] !== '' ? $m[3] : ($m[4] ?? '');

            if ($key === 'from') {
                $result['from'] = $val;
            } elseif ($key === 'subject') {
                $result['subject'] = $val;
            } elseif ($key === 'has' && strtolower($val) === 'attachment') {
                $result['has_attachment'] = true;
            } elseif ($key === 'after') {
                $result['after'] = $val;
            } elseif ($key === 'before') {
                $result['before'] = $val;
            }

            return '';
        }, $raw);

        $result['text'] = trim((string) preg_replace('/\s+/', ' ', (string) $remaining));

        return $result;
    }
}
