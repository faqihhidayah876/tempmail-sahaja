@extends('admin.layout')

@section('title', 'Mailbox: ' . $mailbox->address)

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('admin.mailboxes.index') }}" class="text-xs font-medium text-slate-500 hover:text-blue-600">
            ← Kembali ke Daftar Mailbox
        </a>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.compose', ['mailbox_id' => $mailbox->id]) }}"
                class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition"
            >
                Kirim Pesan Admin
            </a>
            <form method="POST" action="{{ route('admin.mailboxes.destroy', $mailbox) }}" data-confirm="Hapus mailbox ini beserta seluruh emailnya?">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer">
                    Hapus Mailbox
                </button>
            </form>
        </div>
    </div>

    <!-- Mailbox Meta -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-400">Address</div>
            <div class="font-semibold break-all">{{ $mailbox->address }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Lifespan / Expires</div>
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
            <div class="text-xs text-slate-400">IP Created</div>
            <div class="font-medium">{{ $mailbox->ip_created ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Emails Loaded</div>
            <div class="font-medium">{{ $emails->count() }}</div>
        </div>
    </div>

    <!-- Emails Table -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Sender</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">Flags</th>
                        <th class="px-4 py-3">Size</th>
                        <th class="px-4 py-3">Received</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($emails as $email)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $email->sender_name ?: '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $email->sender_email }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-md truncate">{{ $email->subject }}</td>
                            <td class="px-4 py-3 text-xs space-x-1">
                                @if ($email->is_admin_message)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 font-semibold">Admin</span>
                                @endif
                                @if ($email->is_deleted)
                                    <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-200">Trash</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $email->size_kb }} KB</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $email->received_at?->format('d M Y H:i') }}</td>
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
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">Belum ada email di mailbox ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

