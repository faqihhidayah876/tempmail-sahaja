<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupLog;
use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Services\MailboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalMailboxes = Mailbox::count();
        $activeMailboxes = Mailbox::active()->count();
        $totalEmails = TempEmail::count();
        $totalTrash = TempEmail::where('is_deleted', true)->count();

        $lookupsToday = LookupLog::where('created_at', '>=', now()->startOfDay())->count();
        $lookupsTotal = LookupLog::count();
        $otpEmails = TempEmail::whereNotNull('otp_code')->count();
        $otpRatioPct = $totalEmails > 0 ? round(($otpEmails / $totalEmails) * 100, 1) : 0.0;

        $diskTotalBytes = (float) (@disk_total_space(storage_path()) ?: 0);
        $diskFreeBytes = (float) (@disk_free_space(storage_path()) ?: 0);
        $diskTotal = round($diskTotalBytes / 1073741824, 2);
        $diskFree = round($diskFreeBytes / 1073741824, 2);
        $diskUsedPct = $diskTotalBytes > 0
            ? round((1 - ($diskFreeBytes / $diskTotalBytes)) * 100, 1)
            : 0.0;
        $diskCritical = $diskUsedPct >= 90.0;

        $startDate = now()->subDays(13)->startOfDay();
        $rawChart = TempEmail::query()
            ->select(DB::raw('date(received_at) as d'), DB::raw('COUNT(*) as c'))
            ->where('received_at', '>=', $startDate)
            ->groupBy('d')
            ->pluck('c', 'd');

        $chartLabels = [];
        $chartValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $chartLabels[] = $day->format('d M');
            $chartValues[] = (int) ($rawChart[$key] ?? 0);
        }

        // Top sender domains (SQLite-safe)
        $topSenderDomains = TempEmail::query()
            ->whereNotNull('sender_email')
            ->where('sender_email', 'like', '%@%')
            ->selectRaw("LOWER(SUBSTR(sender_email, INSTR(sender_email, '@') + 1)) as domain, COUNT(*) as total")
            ->groupBy('domain')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Mailboxes with most attachment emails (SQLite-safe without HAVING on non-aggregate)
        $topAttachmentMailboxes = Mailbox::query()
            ->whereHas('emails', function ($q) {
                $q->whereNotNull('attachments_meta')->where('attachments_meta', '!=', '[]');
            })
            ->withCount(['emails as attachment_emails_count' => function ($q) {
                $q->whereNotNull('attachments_meta')->where('attachments_meta', '!=', '[]');
            }])
            ->orderByDesc('attachment_emails_count')
            ->limit(5)
            ->get();

        // Abuse flags: IPs with >= 15 lookups or >= 10 generates in last hour
        $oneHourAgo = now()->subHour();
        $lookupAbuse = LookupLog::query()
            ->where('created_at', '>=', $oneHourAgo)
            ->selectRaw('ip, COUNT(*) as total')
            ->groupBy('ip')
            ->having('total', '>=', 15)
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $generateAbuse = Mailbox::query()
            ->whereNotNull('ip_created')
            ->where('created_at', '>=', $oneHourAgo)
            ->selectRaw('ip_created as ip, COUNT(*) as total')
            ->groupBy('ip_created')
            ->having('total', '>=', 10)
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $recentMailboxes = Mailbox::withCount('emails')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalMailboxes',
            'activeMailboxes',
            'totalEmails',
            'totalTrash',
            'lookupsToday',
            'lookupsTotal',
            'otpEmails',
            'otpRatioPct',
            'diskTotal',
            'diskFree',
            'diskUsedPct',
            'diskCritical',
            'chartLabels',
            'chartValues',
            'topSenderDomains',
            'topAttachmentMailboxes',
            'lookupAbuse',
            'generateAbuse',
            'recentMailboxes'
        ));
    }

    public function manualPurge(): RedirectResponse
    {
        $count = MailboxService::purgeExpired();

        return back()->with('status', "Purged {$count} expired mailbox(es).");
    }

    public function purgeForeverOldest(): RedirectResponse
    {
        $count = MailboxService::purgeOldestForever(10);

        return back()->with('status', "Purged {$count} oldest forever mailbox(es).");
    }
}
