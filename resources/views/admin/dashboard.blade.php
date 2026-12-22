@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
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

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 flex flex-col justify-between">
            <div>
                <div class="text-sm font-semibold">Maintenance</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Hapus semua mailbox yang sudah kedaluwarsa beserta emailnya.</p>
            </div>
            <form method="POST" action="{{ route('admin.purge') }}" class="mt-3">
                @csrf
                <button
                    type="submit"
                    class="w-full py-2 px-4 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Manual Purge Expired
                </button>
            </form>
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
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $mailbox->lifespan }}</td>
                            <td class="px-5 py-3">{{ $mailbox->emails_count }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $mailbox->created_at?->diffForHumans() }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.mailboxes.show', $mailbox) }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6 text-center text-slate-400 text-xs">Belum ada mailbox.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

