@extends('admin.layout')

@section('title', 'Compose Admin Message')

@section('content')
    <div class="max-w-2xl bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e8eaed] dark:border-[#3c4043] rounded-2xl p-6">
        <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] mb-5">
            Pesan diinjeksi langsung ke inbox mailbox tujuan sebagai <strong class="text-[#1f1f1f] dark:text-[#e3e3e3]">{{ config('tempmail.admin_sender_name') }}</strong> ({{ config('tempmail.admin_sender_email') }}).
        </p>

        <form method="POST" action="{{ route('admin.compose.send') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-2">Target</label>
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
                <label for="target_mailbox_id" class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Pilih Mailbox</label>
                <select id="target_mailbox_id" name="target_mailbox_id" class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-white dark:bg-[#1e1f20] px-3.5 text-sm focus:border-[#0b57d0] focus:outline-none">
                    <option value="">-- Pilih mailbox --</option>
                    @foreach ($mailboxes as $m)
                        <option value="{{ $m->id }}" {{ (string) old('target_mailbox_id', $mailbox?->id) === (string) $m->id ? 'selected' : '' }}>
                            {{ $m->address }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="subject" class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Subject</label>
                <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required maxlength="500" class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-white dark:bg-[#1e1f20] px-3.5 text-sm focus:border-[#0b57d0] focus:outline-none">
            </div>

            <div>
                <label for="body" class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Message Body (Plain Text)</label>
                <textarea id="body" name="body" rows="8" required class="w-full rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-white dark:bg-[#1e1f20] p-3.5 text-sm focus:border-[#0b57d0] focus:outline-none">{{ old('body') }}</textarea>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="notify_telegram" value="1" {{ old('notify_telegram') ? 'checked' : '' }} class="rounded">
                    <span>Kirim juga notifikasi Telegram (jika mailbox terhubung ke bot)</span>
                </label>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 h-11 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    Kirim Pesan
                </button>
            </div>
        </form>
    </div>
@endsection
