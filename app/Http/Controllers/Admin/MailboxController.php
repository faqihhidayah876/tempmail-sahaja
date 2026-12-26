<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Services\MailboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MailboxController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $mailboxes = Mailbox::with('user:id,name,username,sahaja_email,email')
            ->withCount('emails')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('local_part', 'like', $like)
                        ->orWhere('address', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.mailboxes', compact('mailboxes', 'search'));
    }

    public function show(Mailbox $mailbox): View
    {
        $mailbox->load('user:id,name,username,sahaja_email,email');
        $emails = $mailbox->emails()
            ->orderByDesc('received_at')
            ->limit(200)
            ->get();

        return view('admin.mailbox-show', compact('mailbox', 'emails'));
    }

    public function destroy(Mailbox $mailbox): RedirectResponse
    {
        $address = $mailbox->address;
        MailboxService::cleanupAttachmentsForMailbox($mailbox->id);
        $mailbox->delete();

        return redirect()
            ->route('admin.mailboxes.index')
            ->with('status', "Mailbox {$address} deleted.");
    }

    public function toggleVisibility(Mailbox $mailbox): RedirectResponse
    {
        $next = $mailbox->visibility === 'private' ? 'public' : 'private';
        $mailbox->update(['visibility' => $next]);

        return back()->with('status', "Visibility {$mailbox->address} diubah ke {$next}.");
    }

    public function resetPin(Mailbox $mailbox): RedirectResponse
    {
        $mailbox->update(['pin_hash' => null]);

        return back()->with('status', "PIN untuk {$mailbox->address} telah direset.");
    }
}
