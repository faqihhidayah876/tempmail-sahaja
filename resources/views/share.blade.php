<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shared Inbox (Read-Only) — {{ $mailbox->address }}</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-[#f6f8fc] text-[#1f1f1f] font-sans antialiased">
    <header class="h-16 bg-white border-b border-[#e8eaed] px-4 flex items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
            <a href="/" class="h-12 flex items-center overflow-hidden shrink-0">
                <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-32 w-auto max-w-none object-contain -mx-3">
            </a>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#d3e3fd] text-[#001d35] shrink-0">Read-Only Share</span>
        </div>
        <div class="text-xs sm:text-sm font-medium text-[#5f6368] truncate">{{ $mailbox->address }}</div>
    </header>

    <main class="max-w-4xl mx-auto p-4 sm:p-6">
        <div class="bg-white rounded-2xl border border-[#e0e3e7] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#f1f3f4] flex items-center justify-between">
                <h1 class="text-sm font-semibold">Inbox ({{ $emails->count() }})</h1>
                <span class="text-xs text-[#5f6368]">Mode hanya-baca (tidak dapat menghapus/mengubah)</span>
            </div>

            <div class="divide-y divide-[#f1f3f4]">
                @forelse ($emails as $email)
                    <details class="group">
                        <summary class="px-5 py-3.5 flex items-center justify-between gap-3 cursor-pointer hover:bg-[#f2f6fc] list-none">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold truncate">{{ $email->sender_name ?: $email->sender_email ?: 'Unknown' }}</span>
                                    @if ($email->otp_code)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">OTP: {{ $email->otp_code }}</span>
                                    @endif
                                </div>
                                <div class="text-sm text-[#1f1f1f] truncate">{{ $email->subject ?: '(no subject)' }}</div>
                            </div>
                            <span class="text-xs text-[#5f6368] shrink-0">{{ $email->received_at?->format('d M H:i') }}</span>
                        </summary>
                        <div class="px-5 pb-4 pt-1 bg-[#f9fbfd]">
                            <iframe
                                srcdoc="{{ $email->body_html ?: '<!doctype html><html><body style=\"font-family:system-ui,sans-serif;font-size:14px;white-space:pre-wrap;margin:12px;\">'.e($email->body_text ?? '(kosong)').'</body></html>' }}"
                                sandbox=""
                                referrerpolicy="no-referrer"
                                class="w-full h-72 border border-[#e0e3e7] rounded-xl bg-white"
                            ></iframe>
                        </div>
                    </details>
                @empty
                    <div class="p-10 text-center text-sm text-[#5f6368]">Belum ada email di inbox ini.</div>
                @endforelse
            </div>
        </div>
    </main>
</body>
</html>

