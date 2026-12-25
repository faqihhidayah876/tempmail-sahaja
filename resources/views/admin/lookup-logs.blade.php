@extends('admin.layout')

@section('title', 'Lookup Logs')

@section('content')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.lookup-logs.index') }}" class="flex flex-wrap items-center gap-2 w-full max-w-xl">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari IP atau alamat..."
                class="flex-1 min-w-[180px] h-10 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-4 text-sm focus:border-[#0b57d0] focus:outline-none"
            >
            <select name="found" class="h-10 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-3.5 text-sm">
                <option value="">Semua Status</option>
                <option value="1" {{ $found === '1' ? 'selected' : '' }}>Found</option>
                <option value="0" {{ $found === '0' ? 'selected' : '' }}>Not Found</option>
            </select>
            <button type="submit" class="h-10 px-5 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-medium transition cursor-pointer">
                Filter
            </button>
        </form>
        <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Total: {{ $logs->total() }}</div>
    </div>

    <div class="bg-white dark:bg-[#1e1f20] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#f6f8fc] dark:bg-[#2d2e30] text-[11px] uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">IP</th>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f3f4] dark:divide-[#2d2e30]">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30]/60 transition">
                            <td class="px-4 py-2.5 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $log->ip }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $log->address }}</td>
                            <td class="px-4 py-2.5 text-xs">
                                @if ($log->found)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200 font-semibold">Found</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-[#f1f3f4] dark:bg-[#2d2e30] text-[#5f6368] dark:text-[#9aa0a6]">Not Found</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-[#5f6368] dark:text-[#9aa0a6] text-xs">Belum ada log lookup.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
@endsection
