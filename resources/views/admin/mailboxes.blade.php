@extends('admin.layout')

@section('title', 'Mailboxes')

@section('content')
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.mailboxes.index') }}" class="flex items-center gap-2 max-w-md w-full">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari alamat atau local part..."
                class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
            >
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium cursor-pointer">
                Search
            </button>
        </form>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.lookup-logs.index') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">Lihat Lookup Log</a>
            <div class="text-xs text-slate-500">Total: {{ $mailboxes->total() }}</div>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Visibility</th>
                        <th class="px-4 py-3">Lookups</th>
                        <th class="px-4 py-3">Telegram</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Emails</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($mailboxes as $mailbox)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $mailbox->address }}</div>
                                <div class="text-[11px] text-slate-400">{{ $mailbox->lifespan }} · {{ $mailbox->ip_created ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $mailbox->visibility === 'private' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200' }}">
                                    {{ $mailbox->visibility }}
                                </span>
                                @if ($mailbox->hasPin())
                                    <span class="ml-1 text-[10px] text-slate-400">(PIN)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $mailbox->lookup_count }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $mailbox->telegram_chat_id ?: '-' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($mailbox->expires_at === null)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">Forever</span>
                                @elseif ($mailbox->isExpired())
                                    <span class="text-red-500 font-medium">Expired ({{ $mailbox->expires_at->format('d M H:i') }})</span>
                                @else
                                    {{ $mailbox->expires_at->format('d M Y H:i') }}
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $mailbox->emails_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.mailboxes.show', $mailbox) }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">View</a>
                                <form method="POST" action="{{ route('admin.mailboxes.toggle-visibility', $mailbox) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-slate-600 dark:text-slate-300 hover:underline cursor-pointer">
                                        {{ $mailbox->visibility === 'private' ? 'Set Public' : 'Set Private' }}
                                    </button>
                                </form>
                                @if ($mailbox->hasPin())
                                    <form method="POST" action="{{ route('admin.mailboxes.reset-pin', $mailbox) }}" class="inline" data-confirm="Reset PIN untuk mailbox ini?">
                                        @csrf
                                        <button type="submit" class="text-xs font-medium text-amber-600 dark:text-amber-400 hover:underline cursor-pointer">Reset PIN</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.mailboxes.destroy', $mailbox) }}" class="inline" data-confirm="Hapus mailbox ini beserta seluruh emailnya?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">Tidak ada mailbox ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $mailboxes->links() }}
    </div>
@endsection
