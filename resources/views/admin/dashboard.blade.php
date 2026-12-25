@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    @if ($diskCritical)
        <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-950/60 border border-red-300 dark:border-red-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="text-sm font-bold text-red-800 dark:text-red-200">Peringatan Kapasitas Disk Kritis ({{ $diskUsedPct }}% terpakai)</div>
                <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Sisa disk kurang dari 10% ({{ $diskFree }} GB tersisa). Pertimbangkan untuk menghapus mailbox forever tertua yang jarang diakses.</p>
            </div>
            <form method="POST" action="{{ route('admin.purge-forever') }}" data-confirm="Hapus 10 mailbox 'forever' paling lama tidak diakses beserta seluruh emailnya?">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shrink-0 cursor-pointer">
                    Purge Forever Mailbox Tertua
                </button>
            </form>
        </div>
    @endif

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Mailboxes</div>
            <div class="text-2xl font-bold mt-1">{{ number_format($totalMailboxes) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Active Mailboxes</div>
            <div class="text-2xl font-bold mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($activeMailboxes) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Emails</div>
            <div class="text-2xl font-bold mt-1 text-blue-600 dark:text-blue-400">{{ number_format($totalEmails) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">OTP Ratio</div>
            <div class="text-2xl font-bold mt-1 text-indigo-600 dark:text-indigo-400">{{ $otpRatioPct }}%</div>
            <div class="text-[11px] text-slate-400">{{ number_format($otpEmails) }} email OTP</div>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Lookup Hari Ini</div>
            <div class="text-2xl font-bold mt-1">{{ number_format($lookupsToday) }}</div>
            <div class="text-[11px] text-slate-400">Total: {{ number_format($lookupsTotal) }}</div>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">In Trash</div>
            <div class="text-2xl font-bold mt-1 text-amber-600 dark:text-amber-400">{{ number_format($totalTrash) }}</div>
        </div>
    </div>

    <!-- Disk Usage + Manual Purge -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-semibold">Disk Usage (Storage Partition)</span>
                <span class="text-xs font-semibold {{ $diskUsedPct >= 85 ? 'text-red-600' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ $diskUsedPct }}% used ({{ $diskFree }} GB free / {{ $diskTotal }} GB)
                </span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                <div
                    class="h-full rounded-full {{ $diskUsedPct >= 85 ? 'bg-red-500' : ($diskUsedPct >= 70 ? 'bg-amber-500' : 'bg-blue-600') }}"
                    style="width: {{ min(100, max(0, $diskUsedPct)) }}%"
                ></div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 flex flex-col justify-between gap-2">
            <div>
                <div class="text-sm font-semibold">Maintenance</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Hapus mailbox expired atau forever tertua.</p>
            </div>
            <div class="flex flex-col gap-2">
                <form method="POST" action="{{ route('admin.purge') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full py-2 px-4 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer"
                    >
                        Manual Purge Expired
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.purge-forever') }}" data-confirm="Hapus 10 mailbox 'forever' paling lama tidak diakses beserta emailnya?">
                    @csrf
                    <button
                        type="submit"
                        class="w-full py-1.5 px-4 rounded-lg border border-red-300 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold transition cursor-pointer"
                    >
                        Purge Forever Tertua
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Emails Chart (14 days) -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 mb-6">
        <h2 class="text-sm font-semibold mb-4">Emails Received (Last 14 Days)</h2>
        <div class="h-64">
            <canvas
                id="emailsChart"
                data-labels='@json($chartLabels)'
                data-values='@json($chartValues)'
            ></canvas>
        </div>
    </div>

    <!-- Insights Grid: Top Sender Domains, Attachments, Abuse Flags -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5">
            <h3 class="text-sm font-semibold mb-3">Top Sender Domains</h3>
            <div class="space-y-2 text-xs">
                @forelse ($topSenderDomains as $row)
                    <div class="flex items-center justify-between">
                        <span class="truncate text-slate-700 dark:text-slate-300">{{ $row->domain }}</span>
                        <span class="font-semibold">{{ $row->total }}</span>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada data pengirim.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5">
            <h3 class="text-sm font-semibold mb-3">Top Attachment Mailboxes</h3>
            <div class="space-y-2 text-xs">
                @forelse ($topAttachmentMailboxes as $m)
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('admin.mailboxes.show', $m) }}" class="truncate text-blue-600 dark:text-blue-400 hover:underline">{{ $m->address }}</a>
                        <span class="font-semibold shrink-0">{{ $m->attachment_emails_count }}</span>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada email dengan lampiran.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold">Abuse Flags (1 Jam)</h3>
                <a href="{{ route('admin.lookup-logs.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Lookup Logs</a>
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
                    <p class="text-emerald-600 dark:text-emerald-400">Tidak ada indikasi abuse dalam 1 jam terakhir.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Mailboxes -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-semibold">Recent Mailboxes</h2>
            <a href="{{ route('admin.mailboxes.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-2.5">Address</th>
                        <th class="px-5 py-2.5">Visibility</th>
                        <th class="px-5 py-2.5">Lifespan</th>
                        <th class="px-5 py-2.5">Emails</th>
                        <th class="px-5 py-2.5">Created</th>
                        <th class="px-5 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($recentMailboxes as $mailbox)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $mailbox->address }}</td>
                            <td class="px-5 py-3 text-xs">{{ $mailbox->visibility }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $mailbox->lifespan }}</td>
                            <td class="px-5 py-3">{{ $mailbox->emails_count }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $mailbox->created_at?->diffForHumans() }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.mailboxes.show', $mailbox) }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-6 text-center text-slate-400 text-xs">Belum ada mailbox.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
