@extends('admin.layout')

@section('title', 'Mailbox: ' . $mailbox->address)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.mailboxes.index') }}" class="text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6] hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">
            ← Kembali ke Daftar Mailbox
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.compose', ['mailbox_id' => $mailbox->id]) }}" class="px-4 py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-xs font-semibold transition">
                Kirim Pesan Admin
            </a>
            <form method="POST" action="{{ route('admin.mailboxes.destroy', $mailbox) }}" data-confirm="Hapus mailbox ini beserta seluruh emailnya?">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer">
                    Hapus Mailbox
                </button>
            </form>
        </div>
    </div>

    <!-- Mailbox Meta -->
    <div class="bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-5 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Address</div>
            <div class="font-semibold break-all">{{ $mailbox->address }}</div>
            @if (! empty($mailbox->aliases))
                <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6] mt-0.5">Aliases: {{ implode(', ', $mailbox->aliases) }}</div>
            @endif
        </div>
        <div>
            <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Lifespan / Expires</div>
            <div class="font-medium">
                {{ $mailbox->lifespan }} —
                @if ($mailbox->expires_at === null)
                    Forever
                @else
                    {{ $mailbox->expires_at->format('d M Y H:i') }}
                @endif
            </div>
        </div>
        <div>
            <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Pemilik / Visibility</div>
            <div class="font-medium">
                {{ $mailbox->user ? ($mailbox->user->sahaja_email ?: $mailbox->user->username ?: $mailbox->user->email) : 'Guest' }}
                · {{ $mailbox->visibility }}
            </div>
            <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">IP: {{ $mailbox->ip_created ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Emails Loaded</div>
            <div class="font-medium">{{ $emails->count() }}</div>
        </div>
    </div>

    <!-- Emails Table -->
    <div class="bg-white dark:bg-[#1e1f20] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#f6f8fc] dark:bg-[#2d2e30] text-[11px] uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">
                    <tr>
                        <th class="px-4 py-3">Sender / Recipient</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">Flags</th>
                        <th class="px-4 py-3">Size</th>
                        <th class="px-4 py-3">Received</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f3f4] dark:divide-[#2d2e30]">
                    @forelse ($emails as $email)
                        <tr class="hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30]/60 transition">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $email->sender_name ?: '-' }}</div>
                                <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $email->is_sent ? 'To: '.$email->recipient_email : $email->sender_email }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-md truncate">{{ $email->subject }}</td>
                            <td class="px-4 py-3 text-xs space-x-1">
                                @if ($email->is_sent)
                                    <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200 font-semibold">Sent ({{ $email->delivery_status }})</span>
                                @endif
                                @if ($email->is_admin_message)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 font-semibold">Admin</span>
                                @endif
                                @if ($email->is_deleted)
                                    <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-200">Trash</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $email->size_kb }} KB</td>
                            <td class="px-4 py-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">{{ $email->received_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.emails.destroy', $email) }}" data-confirm="Hapus email ini secara permanen?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[#5f6368] dark:text-[#9aa0a6] text-xs">Belum ada email di mailbox ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
