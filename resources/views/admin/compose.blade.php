@extends('admin.layout')

@section('title', 'Compose Admin Message')

@section('content')
    <div class="max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6">
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
            Pesan diinjeksi langsung ke inbox mailbox tujuan sebagai <strong>{{ config('tempmail.admin_sender_name') }}</strong> ({{ config('tempmail.admin_sender_email') }}). Tidak menggunakan SMTP eksternal.
        </p>

        <form method="POST" action="{{ route('admin.compose.send') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Target</label>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_type" value="single" {{ old('target_type', 'single') === 'single' ? 'checked' : '' }}>
                        <span>Single Mailbox</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_type" value="active" {{ old('target_type') === 'active' ? 'checked' : '' }}>
                        <span>All Active Mailboxes</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_type" value="all" {{ old('target_type') === 'all' ? 'checked' : '' }}>
                        <span>All Mailboxes</span>
                    </label>
                </div>
            </div>

            <div id="singleMailboxWrap">
                <label for="target_mailbox_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Pilih Mailbox
                </label>
                <select
                    id="target_mailbox_id"
                    name="target_mailbox_id"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
                    <option value="">-- Pilih mailbox --</option>
                    @foreach ($mailboxes as $m)
                        <option value="{{ $m->id }}" {{ (string) old('target_mailbox_id', $mailbox?->id) === (string) $m->id ? 'selected' : '' }}>
                            {{ $m->address }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="subject" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Subject</label>
                <input
                    id="subject"
                    name="subject"
                    type="text"
                    value="{{ old('subject') }}"
                    required
                    maxlength="500"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="body" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Message Body (Plain Text)</label>
                <textarea
                    id="body"
                    name="body"
                    rows="10"
                    required
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >{{ old('body') }}</textarea>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="notify_telegram" value="1" {{ old('notify_telegram') ? 'checked' : '' }}>
                    <span>Kirim juga notifikasi Telegram (jika mailbox terhubung ke bot)</span>
                </label>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition cursor-pointer"
                >
                    Kirim Pesan
                </button>
            </div>
        </form>
    </div>
@endsection

