<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        $diskTotalBytes = (float) (@disk_total_space(storage_path()) ?: 0);
        $diskFreeBytes = (float) (@disk_free_space(storage_path()) ?: 0);
        $diskTotal = round($diskTotalBytes / 1073741824, 2);
        $diskFree = round($diskFreeBytes / 1073741824, 2);
        $diskUsedPct = $diskTotalBytes > 0
            ? round((1 - ($diskFreeBytes / $diskTotalBytes)) * 100, 1)
            : 0.0;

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

        $recentMailboxes = Mailbox::withCount('emails')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalMailboxes',
            'activeMailboxes',
            'totalEmails',
            'totalTrash',
            'diskTotal',
            'diskFree',
            'diskUsedPct',
            'chartLabels',
            'chartValues',
            'recentMailboxes'
        ));
    }

    public function manualPurge(): RedirectResponse
    {
        $count = MailboxService::purgeExpired();

        return back()->with('status', "Purged {$count} expired mailbox(es).");
    }
}

