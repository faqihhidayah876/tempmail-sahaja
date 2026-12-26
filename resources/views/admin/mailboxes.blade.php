@extends('admin.layout')

@section('title', 'Mailboxes')

@section('content')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.mailboxes.index') }}" class="flex items-center gap-2 max-w-md w-full">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari alamat atau local part..."
                class="flex-1 h-10 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-4 text-sm focus:border-[#0b57d0] focus:bg-white dark:focus:bg-[#303134] focus:outline-none"
            >
            <button type="submit" class="h-10 px-5 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-medium transition cursor-pointer">
                Cari
            </button>
        </form>
        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('admin.lookup-logs.index') }}" class="font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">Lookup Logs</a>
            <span class="text-[#5f6368] dark:text-[#9aa0a6]">Total: {{ $mailboxes->total() }}</span>
        </div>
    </div>

    <div class="bg-white dark:bg-[#1e1f20] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#f6f8fc] dark:bg-[#2d2e30] text-[11px] uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">
                    <tr>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Pemilik</th>
                        <th class="px-4 py-3">Visibility</th>
                        <th class="px-4 py-3">Lookups</th>
                        <th class="px-4 py-3">Telegram</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Emails</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f3f4] dark:divide-[#2d2e30]">
                    @forelse ($mailboxes as $mailbox)
                        <tr class="hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30]/60 transition">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $mailbox->address }}</div>
                                <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">{{ $mailbox->lifespan }} · {{ $mailbox->ip_created ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($mailbox->user)
                                    <span class="px-2 py-0.5 rounded-full bg-[#eaf1fb] dark:bg-[#0842a0]/50 text-[#0b57d0] dark:text-[#a8c7fa] font-medium">
                                        {{ $mailbox->user->sahaja_email ?: $mailbox->user->username ?: $mailbox->user->email }}
                                    </span>
                                @else
                                    <span class="text-[#5f6368] dark:text-[#9aa0a6]">Guest</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $mailbox->visibility === 'private' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200' }}">
                                    {{ $mailbox->visibility }}
                                </span>
                                @if ($mailbox->hasPin())
                                    <span class="ml-1 text-[10px] text-[#5f6368] dark:text-[#9aa0a6]">(PIN)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $mailbox->lookup_count }}</td>
                            <td class="px-4 py-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $mailbox->telegram_chat_id ?: '-' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($mailbox->expires_at === null)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-medium">Forever</span>
                                @elseif ($mailbox->isExpired())
                                    <span class="px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 font-medium">Expired</span>
                                @else
                                    {{ $mailbox->expires_at->format('d M Y H:i') }}
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $mailbox->emails_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.mailboxes.show', $mailbox) }}" class="text-xs font-semibold text-[#0b57d0] dark:text-[#a8c7fa] hover:underline">View</a>
                                <form method="POST" action="{{ route('admin.mailboxes.toggle-visibility', $mailbox) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-[#444746] dark:text-[#c4c7c5] hover:underline cursor-pointer">
                                        {{ $mailbox->visibility === 'private' ? 'Public' : 'Private' }}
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
                            <td colspan="8" class="px-4 py-8 text-center text-[#5f6368] dark:text-[#9aa0a6] text-xs">Tidak ada mailbox ditemukan.</td>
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
