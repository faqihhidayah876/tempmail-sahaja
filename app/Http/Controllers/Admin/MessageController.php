<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Services\AdminMessageService;
use App\Services\MailboxService;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function composeForm(Request $request): View
    {
        $mailbox = $request->query('mailbox_id')
            ? Mailbox::find($request->query('mailbox_id'))
            : null;

        $mailboxes = Mailbox::active()
            ->orderByDesc('created_at')
            ->limit(500)
            ->get(['id', 'address', 'telegram_chat_id']);

        return view('admin.compose', compact('mailbox', 'mailboxes'));
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'string', 'in:single,active,all'],
            'target_mailbox_id' => ['required_if:target_type,single', 'nullable', 'exists:mailboxes,id'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:200000'],
            'notify_telegram' => ['nullable', 'boolean'],
        ]);

        $notifyTelegram = $request->boolean('notify_telegram');
        $telegramSent = 0;

        if ($validated['target_type'] === 'single') {
            $targetMailbox = Mailbox::findOrFail($validated['target_mailbox_id']);
            AdminMessageService::sendToMailbox($targetMailbox, $validated['subject'], $validated['body']);
            $count = 1;
            if ($notifyTelegram && $targetMailbox->telegram_chat_id) {
                if (TelegramBotService::sendMessage($targetMailbox->telegram_chat_id, "[SAHAJA Admin] {$validated['subject']}\n\n{$validated['body']}")) {
                    $telegramSent++;
                }
            }
        } else {
            $count = AdminMessageService::sendBroadcast(
                $validated['target_type'],
                $validated['subject'],
                $validated['body']
            );
            if ($notifyTelegram) {
                $tgQuery = $validated['target_type'] === 'active'
                    ? Mailbox::active()->whereNotNull('telegram_chat_id')
                    : Mailbox::whereNotNull('telegram_chat_id');

                $tgQuery->chunkById(100, function ($mailboxes) use ($validated, &$telegramSent) {
                    foreach ($mailboxes as $m) {
                        if (TelegramBotService::sendMessage((string) $m->telegram_chat_id, "[SAHAJA Admin] {$validated['subject']}\n\n{$validated['body']}")) {
                            $telegramSent++;
                        }
                    }
                });
            }
        }

        $status = "Message sent to {$count} mailbox(es).";
        if ($notifyTelegram) {
            $status .= " Telegram notified: {$telegramSent}.";
        }

        return back()->with('status', $status);
    }

    public function destroyEmail($email): RedirectResponse
    {
        $record = TempEmail::findOrFail($email);
        MailboxService::cleanupAttachmentsForEmail($record);
        $record->delete();

        return back()->with('status', 'Email deleted.');
    }
}
