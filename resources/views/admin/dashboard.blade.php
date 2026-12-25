@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    @if ($diskCritical)
        <div class="mb-6 p-4 rounded-2xl bg-red-50 dark:bg-red-950/60 border border-red-300 dark:border-red-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="text-sm font-semibold text-red-800 dark:text-red-200">Kapasitas Disk Kritis ({{ $diskUsedPct }}% terpakai)</div>
                <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Sisa disk &lt; 10% ({{ $diskFree }} GB free). Hapus mailbox forever tertua untuk membebaskan ruang.</p>
            </div>
            <form method="POST" action="{{ route('admin.purge-forever') }}" data-confirm="Hapus 10 mailbox 'forever' paling lama tidak diakses beserta seluruh emailnya?">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shrink-0 cursor-pointer">
                    Purge Forever Tertua
                </button>
            </form>
        </div>
    @endif

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 mb-6">
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">Total Mailboxes</div>
            <div class="text-2xl font-bold mt-1.5">{{ number_format($totalMailboxes) }}</div>
        </div>
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">Active</div>
            <div class="text-2xl font-bold mt-1.5 text-emerald-600 dark:text-emerald-400">{{ number_format($activeMailboxes) }}</div>
        </div>
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">Total Emails</div>
            <div class="text-2xl font-bold mt-1.5 text-[#0b57d0] dark:text-[#a8c7fa]">{{ number_format($totalEmails) }}</div>
        </div>
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">OTP Ratio</div>
            <div class="text-2xl font-bold mt-1.5 text-indigo-600 dark:text-indigo-400">{{ $otpRatioPct }}%</div>
            <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">{{ number_format($otpEmails) }} OTP</div>
        </div>
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">Lookup Hari Ini</div>
            <div class="text-2xl font-bold mt-1.5">{{ number_format($lookupsToday) }}</div>
            <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">Total {{ number_format($lookupsTotal) }}</div>
        </div>
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-4">
            <div class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">In Trash</div>
            <div class="text-2xl font-bold mt-1.5 text-amber-600 dark:text-amber-400">{{ number_format($totalTrash) }}</div>
        </div>
    </div>

    <!-- Disk Usage + Maintenance -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="lg:col-span-2 bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5 flex flex-col justify-center">
            <div class="flex items-center justify-between mb-2.5 gap-2">
                <span class="text-sm font-semibold">Disk Usage (Storage)</span>
                <span class="text-xs font-semibold {{ $diskUsedPct >= 85 ? 'text-red-600 dark:text-red-400' : 'text-[#5f6368] dark:text-[#c4c7c5]' }}">
                    {{ $diskUsedPct }}% used · {{ $diskFree }} GB free / {{ $diskTotal }} GB
                </span>
            </div>
            <div class="w-full h-3 rounded-full bg-[#e0e3e7] dark:bg-[#1f1f1f] overflow-hidden">
                <div
                    class="h-full rounded-full transition-all {{ $diskUsedPct >= 85 ? 'bg-red-500' : ($diskUsedPct >= 70 ? 'bg-amber-500' : 'bg-[#0b57d0] dark:bg-[#a8c7fa]') }}"
                    style="width: {{ min(100, max(0, $diskUsedPct)) }}%"
                ></div>
            </div>
        </div>

        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5 flex flex-col justify-between gap-3">
            <div>
                <div class="text-sm font-semibold">Maintenance</div>
                <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] mt-0.5">Bersihkan mailbox kedaluwarsa atau forever tertua.</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('admin.purge') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full h-9 px-3 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer">
                        Purge Expired
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.purge-forever') }}" class="flex-1" data-confirm="Hapus 10 mailbox 'forever' paling lama tidak diakses beserta emailnya?">
                    @csrf
                    <button type="submit" class="w-full h-9 px-3 rounded-full border border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold transition cursor-pointer">
                        Purge Forever
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Chart.js -->
    <div class="bg-white dark:bg-[#1e1f20] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5 mb-6">
        <h2 class="text-sm font-semibold mb-4">Emails Received (14 Hari Terakhir)</h2>
        <div class="h-64">
            <canvas id="emailsChart" data-labels='@json($chartLabels)' data-values='@json($chartValues)'></canvas>
        </div>
    </div>

    <!-- Insights -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5">
            <h3 class="text-sm font-semibold mb-3">Top Sender Domains</h3>
            <div class="space-y-2 text-xs">
                @forelse ($topSenderDomains as $row)
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[#444746] dark:text-[#c4c7c5]">{{ $row->domain }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-white dark:bg-[#1f1f1f] font-semibold">{{ $row->total }}</span>
                    </div>
                @empty
                    <p class="text-[#5f6368] dark:text-[#9aa0a6]">Belum ada data pengirim.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5">
            <h3 class="text-sm font-semibold mb-3">Top Attachment Mailboxes</h3>
            <div class="space-y-2 text-xs">
                @forelse ($topAttachmentMailboxes as $m)
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('admin.mailboxes.show', $m) }}" class="truncate text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">{{ $m->address }}</a>
                        <span class="px-2 py-0.5 rounded-full bg-white dark:bg-[#1f1f1f] font-semibold shrink-0">{{ $m->attachment_emails_count }}</span>
                    </div>
                @empty
                    <p class="text-[#5f6368] dark:text-[#9aa0a6]">Belum ada email dengan lampiran.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold">Abuse Flags (1 Jam)</h3>
                <a href="{{ route('admin.lookup-logs.index') }}" class="text-xs text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">Lookup Logs</a>
            </div>
            <div class="space-y-2 text-xs">
                @foreach ($lookupAbuse as $flag)
                    <div class="flex items-center justify-between text-red-600 dark:text-red-400">
                        <span>Lookup: {{ $flag->ip }}</span>
                        <span class="font-semibold">{{ $flag->total }}x</span>
                    </div>
                @endforeach
                @foreach ($generateAbuse as $flag)
                    <div class="flex items-center justify-between text-amber-600 dark:text-amber-400">
                        <span>Generate: {{ $flag->ip }}</span>
                        <span class="font-semibold">{{ $flag->total }}x</span>
                    </div>
                @endforeach
                @if ($lookupAbuse->isEmpty() && $generateAbuse->isEmpty())
                    <p class="text-emerald-600 dark:text-emerald-400">Aman — tidak ada lonjakan abuse 1 jam terakhir.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Mailboxes -->
    <div class="bg-white dark:bg-[#1e1f20] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between">
            <h2 class="text-sm font-semibold">Recent Mailboxes</h2>
            <a href="{{ route('admin.mailboxes.index') }}" class="text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#f6f8fc] dark:bg-[#2d2e30] text-[11px] uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">
                    <tr>
                        <th class="px-5 py-3">Address</th>
                        <th class="px-5 py-3">Visibility</th>
                        <th class="px-5 py-3">Lifespan</th>
                        <th class="px-5 py-3">Emails</th>
                        <th class="px-5 py-3">Created</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f3f4] dark:divide-[#2d2e30]">
                    @forelse ($recentMailboxes as $mailbox)
                        <tr class="hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30]/60 transition">
                            <td class="px-5 py-3 font-medium">{{ $mailbox->address }}</td>
                            <td class="px-5 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $mailbox->visibility === 'private' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200' }}">{{ $mailbox->visibility }}</span>
                            </td>
                            <td class="px-5 py-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $mailbox->lifespan }}</td>
                            <td class="px-5 py-3">{{ $mailbox->emails_count }}</td>
                            <td class="px-5 py-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $mailbox->created_at?->diffForHumans() }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.mailboxes.show', $mailbox) }}" class="text-xs font-semibold text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-[#5f6368] dark:text-[#9aa0a6] text-xs">Belum ada mailbox.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
