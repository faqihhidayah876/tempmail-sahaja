@extends('admin.layout')

@section('title', 'Lookup Logs')

@section('content')
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.lookup-logs.index') }}" class="flex flex-wrap items-center gap-2 w-full max-w-xl">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari IP atau alamat..."
                class="flex-1 min-w-[180px] rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
            >
            <select name="found" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="1" {{ $found === '1' ? 'selected' : '' }}>Found</option>
                <option value="0" {{ $found === '0' ? 'selected' : '' }}>Not Found</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium cursor-pointer">
                Filter
            </button>
        </form>
        <div class="text-xs text-slate-500">Total: {{ $logs->total() }}</div>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">IP</th>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $log->ip }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $log->address }}</td>
                            <td class="px-4 py-2.5 text-xs">
                                @if ($log->found)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200 font-semibold">Found</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">Not Found</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400 text-xs">Belum ada log lookup.</td>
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

