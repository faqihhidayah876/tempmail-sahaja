<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Services\AdminMessageService;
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
            ->get(['id', 'address']);

        return view('admin.compose', compact('mailbox', 'mailboxes'));
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'string', 'in:single,active,all'],
            'target_mailbox_id' => ['required_if:target_type,single', 'nullable', 'exists:mailboxes,id'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:200000'],
        ]);

        if ($validated['target_type'] === 'single') {
            $targetMailbox = Mailbox::findOrFail($validated['target_mailbox_id']);
            AdminMessageService::sendToMailbox($targetMailbox, $validated['subject'], $validated['body']);
            $count = 1;
        } else {
            $count = AdminMessageService::sendBroadcast(
                $validated['target_type'],
                $validated['subject'],
                $validated['body']
            );
        }

        return back()->with('status', "Message sent to {$count} mailbox(es).");
    }

    public function destroyEmail($email): RedirectResponse
    {
        TempEmail::findOrFail($email)->delete();

        return back()->with('status', 'Email deleted.');
    }
}

