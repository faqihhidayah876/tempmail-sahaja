<!DOCTYPE html>
<html lang="id" class="h-full" x-data="mailApp()" x-init="init()" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b57d0">
    <title>SAHAJA Mail — Temporary Email</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-[100dvh] flex flex-col overflow-hidden overflow-x-hidden bg-[#f6f8fc] dark:bg-[#1f1f1f] text-[#1f1f1f] dark:text-[#e3e3e3] font-sans antialiased">

    <!-- Topbar (Desktop Gmail 64px + Mobile Gmail Pill Search Bar) -->
    <header class="h-16 shrink-0 sticky top-0 z-30 bg-[#f6f8fc] dark:bg-[#1f1f1f] px-2 md:px-4 flex items-center gap-1.5 md:gap-4">
        <!-- Left: Hamburger (Desktop + Mobile) + Logo (Desktop) -->
        <div class="flex items-center gap-1 md:gap-2 shrink-0 md:w-60">
            <button
                type="button"
                @click="toggleSidebar()"
                class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer shrink-0"
                aria-label="Toggle sidebar"
                title="Lipat / buka sidebar"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="{{ route('landing') }}" class="hidden md:flex h-12 items-center overflow-hidden shrink-0" aria-label="SAHAJA Mail" title="Beranda SAHAJA Mail">
                <img
                    src="https://cdn.dbimg.app/4Ovs1cD1.png"
                    alt="logo-samping-tempmail-sahaja.png"
                    class="h-36 lg:h-40 w-auto max-w-none object-contain -mx-4"
                >
            </a>
        </div>

        <!-- Center: Gmail Pill Search Bar (Mobile + Desktop) -->
        <div class="flex-1 flex justify-start min-w-0">
            <div class="w-full md:max-w-[720px] h-11 md:h-12 rounded-full bg-[#eaf1fb] dark:bg-[#2d2e30] hover:bg-[#dde3ea] dark:hover:bg-[#35373a] focus-within:bg-white dark:focus-within:bg-[#303134] focus-within:shadow-md flex items-center px-3.5 md:px-4 gap-2.5 md:gap-3 transition">
                <svg class="w-4 h-4 md:w-5 md:h-5 text-[#444746] dark:text-[#9aa0a6] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    @input.debounce.350ms="loadInbox({ silent: true })"
                    @keydown.enter="loadInbox({ silent: false })"
                    placeholder="Telusuri dalam email (from:, subject:, has:attachment)"
                    class="bg-transparent border-0 outline-none flex-1 min-w-0 text-sm md:text-[15px] text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#5f6368] dark:placeholder:text-[#9aa0a6]"
                >
                <button
                    type="button"
                    x-show="searchQuery.length > 0"
                    x-cloak
                    @click="searchQuery = ''; loadInbox({ silent: true })"
                    title="Bersihkan pencarian"
                    class="h-7 w-7 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 transition cursor-pointer shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Right Actions -->
        <div class="flex items-center gap-1 md:gap-1.5 shrink-0">
            <!-- Refresh (Desktop) -->
            <button
                type="button"
                x-show="activeToken"
                x-cloak
                @click="refreshAll()"
                title="Muat ulang"
                class="hidden md:flex h-10 w-10 rounded-full items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer"
            >
                <svg class="w-5 h-5" :class="loading && 'animate-spin'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </button>

            <!-- Dark Mode Toggle -->
            <button
                type="button"
                @click="toggleDarkMode()"
                title="Ubah tema"
                class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer"
            >
                <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
                <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </button>

            <!-- Mailbox Switcher (Mobile circular avatar / Desktop full pill) -->
            <div class="relative" @click.outside="showSwitcher = false">
                <button
                    type="button"
                    @click="showSwitcher = !showSwitcher"
                    class="h-10 w-10 md:w-auto md:h-11 md:px-3.5 rounded-full bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] hover:shadow-md flex items-center justify-center md:justify-start gap-2 md:max-w-[270px] transition cursor-pointer"
                    title="Ganti Mailbox"
                >
                    <span
                        class="h-7 w-7 md:h-6 md:w-6 rounded-full bg-[#1a73e8] text-white text-[11px] font-semibold flex items-center justify-center shrink-0"
                        x-text="activeToken ? initials(mailboxInfo?.address || activeMailbox()?.address || 'M') : 'M'"
                    ></span>
                    <span class="hidden md:inline truncate text-[14px] font-medium text-[#1f1f1f] dark:text-[#e3e3e3]" x-text="mailboxInfo?.address || activeMailbox()?.address || 'Pilih Mailbox'"></span>
                    <span
                        x-show="(mailboxInfo?.counts?.unread || 0) > 0"
                        x-cloak
                        x-text="mailboxInfo?.counts?.unread"
                        class="hidden md:inline px-1.5 py-0.5 text-[11px] font-semibold rounded-full bg-[#0b57d0] text-white shrink-0"
                    ></span>
                    <svg class="hidden md:block w-4 h-4 shrink-0 text-[#5f6368] dark:text-[#9aa0a6]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Switcher Dropdown -->
                <div
                    x-show="showSwitcher"
                    x-cloak
                    x-transition
                    class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-1rem)] rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-2 z-50"
                >
                    <div class="px-3 py-2 flex items-center justify-between border-b border-[#f1f3f4] dark:border-[#3c4043]">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">Mailbox Saya</span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showSwitcher = false; showLookupModal = true"
                                class="text-xs font-medium text-[#5f6368] dark:text-[#c4c7c5] hover:underline cursor-pointer"
                            >
                                Cek Alamat
                            </button>
                            <button
                                type="button"
                                x-show="mailboxInfo?.address"
                                @click="copyAddress()"
                                class="text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:underline cursor-pointer"
                            >
                                Salin Aktif
                            </button>
                        </div>
                    </div>

                    <div class="max-h-64 overflow-y-auto gmail-scroll divide-y divide-[#f1f3f4] dark:divide-[#3c4043] my-1">
                        <template x-if="mailboxes.length === 0">
                            <p class="px-3 py-5 text-xs text-center text-[#5f6368] dark:text-[#9aa0a6]">Belum ada mailbox tersimpan.</p>
                        </template>
                        <template x-for="m in mailboxes" :key="m.token">
                            <div
                                class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043]/60 cursor-pointer transition"
                                :class="m.token === activeToken && 'bg-[#d3e3fd]/60 dark:bg-[#0842a0]/50'"
                                @click="switchMailbox(m.token)"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="m.address"></div>
                                    <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6] flex items-center gap-1.5">
                                        <span x-text="formatExpiry(m.expires_at)" :class="isMailboxExpired(m) && 'text-red-500 font-medium'"></span>
                                        <span x-show="m.visibility === 'private'" class="px-1 rounded bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 text-[10px]">Private</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <span
                                        x-show="(m.unread || 0) > 0"
                                        x-text="m.unread"
                                        class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-[#0b57d0] text-white"
                                    ></span>
                                    <button
                                        type="button"
                                        @click.stop="copyAddress(m.address)"
                                        title="Salin alamat"
                                        class="p-1.5 rounded-full text-[#5f6368] dark:text-[#9aa0a6] hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="removeMailbox(m.token)"
                                        title="Hapus dari daftar"
                                        class="p-1.5 rounded-full text-[#5f6368] dark:text-[#9aa0a6] hover:text-red-600 dark:hover:text-red-400 hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="pt-2 border-t border-[#f1f3f4] dark:border-[#3c4043] flex flex-col gap-1.5">
                        <button
                            type="button"
                            @click="showSwitcher = false; showGenerateModal = true"
                            class="w-full py-2 px-3 rounded-full bg-[#c2e7ff] dark:bg-[#004a77] hover:bg-[#a8d8ff] dark:hover:bg-[#0b57d0] text-[#001d35] dark:text-[#d3e3fd] text-xs font-semibold transition cursor-pointer"
                        >
                            + Buat Mailbox Baru
                        </button>
                        <button
                            type="button"
                            @click="toggleNotifications()"
                            class="w-full py-1.5 px-3 rounded-full text-xs font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#3c4043] transition cursor-pointer"
                            x-text="notificationsEnabled ? 'Notifikasi Browser: Aktif' : 'Aktifkan Notifikasi Browser'"
                        ></button>
                    </div>
                </div>
            </div>

            <!-- SAHAJA ID SSO Login Pill (Guest) / Account Popover (Logged-In) -->
            <template x-if="authReady && !isLoggedIn">
                <a
                    href="/auth/sahaja-id/redirect"
                    title="Masuk dengan SAHAJA ID"
                    class="h-10 px-2.5 sm:px-3.5 rounded-full bg-white dark:bg-[#2d2e30] border border-[#d0d7de] dark:border-[#3c4043] hover:bg-[#eaf1fb] dark:hover:bg-[#3c4043] flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#0b57d0] dark:text-[#a8c7fa] transition shrink-0"
                >
                    <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-5 w-5 object-contain shrink-0">
                    <span class="hidden sm:inline">Masuk</span>
                </a>
            </template>

            <template x-if="authReady && isLoggedIn">
                <div class="relative" @click.outside="showAccountMenu = false" @keydown.escape.window="showAccountMenu = false">
                    <button
                        type="button"
                        @click="showAccountMenu = !showAccountMenu; showSwitcher = false"
                        title="Akun SAHAJA ID"
                        aria-label="Menu Akun SAHAJA ID"
                        class="h-10 pl-1 pr-2 md:px-2.5 rounded-full bg-[#eaf1fb] dark:bg-[#0842a0]/50 border border-[#d3e3fd] dark:border-[#3c4043] hover:shadow-md flex items-center gap-2 max-w-[190px] md:max-w-[230px] transition cursor-pointer"
                    >
                        <img x-show="authUser?.avatar" :src="authUser?.avatar" alt="" class="h-8 w-8 rounded-full object-cover shrink-0">
                        <span x-show="!authUser?.avatar" class="h-8 w-8 rounded-full bg-[#0b57d0] text-white text-xs font-bold flex items-center justify-center shrink-0" x-text="initials(authUser?.name || authUser?.username || 'S')"></span>
                        <span class="hidden md:inline truncate max-w-[150px] text-xs font-semibold text-[#001d35] dark:text-[#d3e3fd]" x-text="authUser?.sahaja_email || authUser?.username"></span>
                        <svg class="w-3.5 h-3.5 text-[#5f6368] dark:text-[#c4c7c5] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Account Popover -->
                    <div
                        x-show="showAccountMenu"
                        x-cloak
                        x-transition
                        class="absolute right-0 top-full mt-2 w-72 max-w-[92vw] rounded-2xl bg-white dark:bg-[#2d2e30] shadow-2xl border border-[#e0e3e7] dark:border-[#3c4043] p-2 z-[80]"
                    >
                        <!-- Account Header -->
                        <div class="p-3 rounded-xl bg-[#f6f8fc] dark:bg-[#1f1f1f] mb-1.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <img x-show="authUser?.avatar" :src="authUser?.avatar" alt="" class="h-10 w-10 rounded-full object-cover shrink-0">
                                <span x-show="!authUser?.avatar" class="h-10 w-10 rounded-full bg-[#0b57d0] text-white text-sm font-bold flex items-center justify-center shrink-0" x-text="initials(authUser?.name || authUser?.username || 'S')"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-bold text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="authUser?.name || authUser?.username"></div>
                                    <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6] truncate" x-text="authUser?.sahaja_email"></div>
                                </div>
                            </div>
                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-[10px] font-semibold text-[#0b57d0] dark:text-[#a8c7fa]">
                                    <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-3.5 w-3.5 object-contain">
                                    <span>SAHAJA ID</span>
                                </span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Sinkron server aktif</span>
                                </span>
                            </div>
                        </div>

                        <!-- Menu Items -->
                        <div class="space-y-0.5 py-1">
                            <a
                                href="https://cloud.sahaja-ai.my.id"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043]/60 transition"
                            >
                                <svg class="w-4 h-4 text-[#0b57d0] dark:text-[#a8c7fa] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
                                </svg>
                                <span>Buka Cloud Sahaja</span>
                            </a>

                            <a
                                href="https://auth.sahaja-ai.my.id"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043]/60 transition"
                            >
                                <svg class="w-4 h-4 text-[#5f6368] dark:text-[#9aa0a6] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>Kelola Akun (SAHAJA ID)</span>
                            </a>

                            <button
                                type="button"
                                x-show="activeToken"
                                @click="showAccountMenu = false; showSettingsModal = true"
                                class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043]/60 transition cursor-pointer text-left"
                            >
                                <svg class="w-4 h-4 text-[#5f6368] dark:text-[#9aa0a6] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Pengaturan Mailbox</span>
                            </button>
                        </div>

                        <div class="my-1.5 border-t border-[#f1f3f4] dark:border-[#3c4043]"></div>

                        <!-- Red Logout Button -->
                        <button
                            type="button"
                            @click="confirmLogout()"
                            class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </header>

    <!-- Main Shell (Sidebar + Rounded White Main Card) -->
    <div class="flex-1 min-h-0 flex relative overflow-hidden">

        <!-- Mobile Sidebar Backdrop -->
        <div
            x-show="showMobileSidebar"
            x-cloak
            x-transition.opacity
            @click="showMobileSidebar = false"
            class="fixed inset-0 z-40 bg-black/50 md:hidden"
        ></div>

        <!-- Sidebar (Desktop collapsible w-64 <-> w-[72px], Mobile slide-over drawer always expanded) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] md:static md:z-auto md:max-w-none shrink-0 bg-[#f6f8fc] dark:bg-[#1f1f1f] shadow-2xl md:shadow-none flex flex-col transform transition-all duration-200 ease-out md:translate-x-0"
            :class="[showMobileSidebar ? 'translate-x-0' : '-translate-x-full md:translate-x-0', sidebarCollapsed ? 'md:w-[72px]' : 'md:w-64']"
        >
            <!-- Mobile Drawer Header -->
            <div class="md:hidden h-16 px-4 flex items-center justify-between shrink-0">
                <a href="{{ route('landing') }}" class="h-12 flex items-center overflow-hidden">
                    <img
                        src="https://cdn.dbimg.app/4Ovs1cD1.png"
                        alt="logo-samping-tempmail-sahaja.png"
                        class="h-32 w-auto max-w-none object-contain -mx-3"
                    >
                </a>
                <button
                    type="button"
                    @click="showMobileSidebar = false"
                    class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] cursor-pointer"
                    aria-label="Tutup menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Primary Actions (Gmail Compose + Mailbox Baru + Cek Inbox) -->
            <div class="px-3 pt-2 pb-3 flex flex-col gap-2 shrink-0" :class="sidebarCollapsed && 'md:px-2 md:items-center'">
                <button
                    type="button"
                    @click="activeToken ? openCompose() : (showGenerateModal = true, showMobileSidebar = false)"
                    :title="activeToken ? 'Tulis Email' : 'Mailbox Baru'"
                    class="inline-flex items-center gap-3 h-14 px-5 rounded-2xl bg-[#c2e7ff] dark:bg-[#004a77] text-[#001d35] dark:text-[#d3e3fd] font-semibold text-[15px] shadow-sm hover:shadow-md hover:bg-[#a8d8ff] dark:hover:bg-[#0b57d0] dark:hover:text-white transition w-fit min-w-[148px] cursor-pointer"
                    :class="sidebarCollapsed && 'md:w-12 md:h-12 md:min-w-0 md:px-0 md:justify-center md:rounded-full'"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                    <span :class="sidebarCollapsed && 'md:hidden'" x-text="activeToken ? 'Tulis' : 'Mailbox Baru'"></span>
                </button>

                <div class="flex items-center gap-1.5" :class="sidebarCollapsed && 'md:flex-col md:w-full'">
                    <button
                        type="button"
                        @click="showGenerateModal = true; showMobileSidebar = false"
                        title="Buat Mailbox Baru"
                        class="flex-1 h-9 px-3 rounded-full border border-[#d0d7de] dark:border-[#3c4043] bg-white dark:bg-[#2d2e30] hover:bg-[#eaf1fb] dark:hover:bg-[#3c4043] text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] flex items-center justify-center gap-1 transition cursor-pointer"
                        :class="sidebarCollapsed && 'md:flex-none md:w-10 md:h-10 md:px-0'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span :class="sidebarCollapsed && 'md:hidden'">Mailbox</span>
                    </button>
                    <button
                        type="button"
                        @click="showLookupModal = true; showMobileSidebar = false"
                        title="Cek Inbox via Alamat"
                        class="flex-1 h-9 px-3 rounded-full border border-[#d0d7de] dark:border-[#3c4043] bg-white dark:bg-[#2d2e30] hover:bg-[#eaf1fb] dark:hover:bg-[#3c4043] text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] flex items-center justify-center gap-1 transition cursor-pointer"
                        :class="sidebarCollapsed && 'md:flex-none md:w-10 md:h-10 md:px-0'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                        <span :class="sidebarCollapsed && 'md:hidden'">Cek Inbox</span>
                    </button>
                </div>
            </div>

            <!-- Folder & Label Navigation Pills -->
            <nav class="px-3 space-y-0.5 shrink-0" :class="sidebarCollapsed && 'md:px-2'">
                <button
                    type="button"
                    @click="setFolder('inbox')"
                    title="Kotak Masuk"
                    class="relative w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'inbox'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Kotak Masuk</span>
                    <span x-show="(mailboxInfo?.counts?.unread || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.unread" class="ml-auto text-xs font-bold" :class="sidebarCollapsed && 'md:hidden'"></span>
                    <span x-show="sidebarCollapsed && (mailboxInfo?.counts?.unread || 0) > 0" x-cloak class="hidden md:block absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#0b57d0] dark:bg-[#a8c7fa]"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('sent')"
                    title="Terkirim"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'sent'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Terkirim</span>
                    <span x-show="(mailboxInfo?.counts?.sent || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.sent" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('otp')"
                    title="OTP"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'otp'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">OTP</span>
                    <span x-show="(mailboxInfo?.counts?.otp || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.otp" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('important')"
                    title="Penting"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'important'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Penting</span>
                    <span x-show="(mailboxInfo?.counts?.important || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.important" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('promo')"
                    title="Promo"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'promo'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Promo</span>
                    <span x-show="(mailboxInfo?.counts?.promo || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.promo" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('starred')"
                    title="Berbintang"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'starred'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Berbintang</span>
                    <span x-show="(mailboxInfo?.counts?.starred || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.starred" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('trash')"
                    title="Sampah"
                    class="w-full flex items-center gap-3.5 h-9 px-4 rounded-full text-[13.5px] transition cursor-pointer select-none"
                    :class="[
                        currentFolder === 'trash'
                            ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                            : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                        sidebarCollapsed && 'md:w-10 md:h-10 md:mx-auto md:px-0 md:justify-center'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed && 'md:hidden'">Sampah</span>
                    <span x-show="(mailboxInfo?.counts?.trash || 0) > 0" x-cloak x-text="mailboxInfo?.counts?.trash" class="ml-auto text-xs font-semibold" :class="sidebarCollapsed && 'md:hidden'"></span>
                </button>
            </nav>

            <!-- Section: MY MAILBOXES -->
            <div class="mt-4 px-3 flex-1 min-h-0 overflow-y-auto gmail-scroll" :class="sidebarCollapsed && 'md:px-2'">
                <div class="flex items-center justify-between px-4 mb-1" :class="sidebarCollapsed && 'md:hidden'">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6]">
                        My Mailboxes
                    </span>
                    <button
                        type="button"
                        @click="showGenerateModal = true; showMobileSidebar = false"
                        title="Buat mailbox baru"
                        class="h-6 w-6 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#eaebef] dark:hover:bg-[#2d2e30] transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                    </button>
                </div>

                <div class="space-y-1">
                    <template x-for="m in mailboxes" :key="m.token">
                        <div
                            @click="switchMailbox(m.token)"
                            :title="m.address"
                            class="group flex items-center gap-2 h-9 px-4 rounded-full text-[13px] cursor-pointer transition min-w-0"
                            :class="[
                                m.token === activeToken
                                    ? 'bg-[#d3e3fd]/70 dark:bg-[#0842a0]/60 text-[#001d35] dark:text-[#d3e3fd] font-semibold'
                                    : 'text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]',
                                sidebarCollapsed && 'md:w-9 md:h-9 md:mx-auto md:px-0 md:justify-center'
                            ]"
                        >
                            <!-- Collapsed Desktop Avatar Initial -->
                            <span
                                x-show="sidebarCollapsed"
                                class="hidden md:flex h-9 w-9 rounded-full bg-[#1a73e8]/15 text-[#1a73e8] dark:bg-[#a8c7fa]/20 dark:text-[#a8c7fa] text-xs font-semibold items-center justify-center shrink-0"
                                :class="m.token === activeToken && 'ring-2 ring-[#0b57d0] dark:ring-[#a8c7fa]'"
                                x-text="initials(m.address)"
                            ></span>

                            <span class="truncate flex-1 min-w-0" :class="[isMailboxExpired(m) && 'line-through opacity-60', sidebarCollapsed && 'md:hidden']" x-text="m.address"></span>
                            <span x-show="(m.unread || 0) > 0" x-text="m.unread" class="text-[11px] font-semibold shrink-0" :class="sidebarCollapsed && 'md:hidden'"></span>
                            <button
                                type="button"
                                @click.stop="removeMailbox(m.token)"
                                title="Hapus dari daftar"
                                class="opacity-100 md:opacity-0 md:group-hover:opacity-100 p-1 rounded-full hover:bg-black/10 dark:hover:bg-white/10 hover:text-red-600 dark:hover:text-red-400 shrink-0 transition cursor-pointer"
                                :class="sidebarCollapsed && 'md:hidden'"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Sidebar Footer -->
            <div class="mt-auto pt-3 pb-3 px-5 border-t border-[#e8eaed] dark:border-[#2d2e30] text-[11px] text-[#5f6368] dark:text-[#9aa0a6] flex items-center justify-between shrink-0" :class="sidebarCollapsed && 'md:hidden'">
                <span>Receive-only</span>
                <span>Auto-refresh 30s</span>
            </div>
        </aside>

        <!-- Main Content Card -->
        <main class="flex-1 min-w-0 bg-white dark:bg-[#1e1f20] md:rounded-tl-2xl md:shadow-sm overflow-hidden flex overflow-x-hidden">

            <!-- Onboarding Card (when no mailbox exists) -->
            <template x-if="!activeToken">
                <div class="flex-1 flex items-center justify-center p-4 sm:p-6 overflow-y-auto gmail-scroll">
                    <div class="max-w-md w-full mx-auto rounded-2xl border border-[#e0e3e7] dark:border-[#3c4043] bg-white dark:bg-[#1e1f20] shadow-lg p-6 sm:p-8 text-center">
                        <div class="h-24 flex items-center justify-center overflow-hidden mb-3">
                            <img
                                src="https://cdn.dbimg.app/4Ovs1cD1.png"
                                alt="logo-samping-tempmail-sahaja.png"
                                class="h-52 sm:h-60 w-auto max-w-none object-contain"
                            >
                        </div>
                        <h1 class="text-xl font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] mb-2">Selamat datang di SAHAJA Mail</h1>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6] mb-5 leading-relaxed">
                            Buat alamat email sementara instan tanpa registrasi, atau cek inbox publik yang sudah ada.
                        </p>

                        <div class="text-left mb-4">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">
                                Masa Aktif Mailbox
                            </label>
                            <select
                                x-model="selectedLifespan"
                                class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-3.5 text-sm text-[#1f1f1f] dark:text-[#e3e3e3] focus:border-[#0b57d0] focus:outline-none transition"
                            >
                                <option value="1h">1 jam</option>
                                <option value="1d">1 hari</option>
                                <option value="7d" :disabled="!isLoggedIn" x-text="isLoggedIn ? '7 hari' : '7 hari (Khusus SAHAJA ID)'"></option>
                                <option value="30d" :disabled="!isLoggedIn" x-text="isLoggedIn ? '30 hari' : '30 hari (Khusus SAHAJA ID)'"></option>
                                <option value="forever" :disabled="!isLoggedIn" x-text="isLoggedIn ? 'Selamanya' : 'Selamanya (Khusus SAHAJA ID)'"></option>
                            </select>
                            <p x-show="!isLoggedIn" class="mt-1.5 text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">
                                <a href="/auth/sahaja-id/redirect" class="text-[#0b57d0] dark:text-[#a8c7fa] font-semibold hover:underline">Masuk dengan SAHAJA ID</a> untuk masa aktif 7 hari–selamanya & sinkron lintas perangkat.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="generateMailbox(selectedLifespan)"
                            :disabled="generating"
                            class="w-full h-12 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white font-semibold text-sm shadow-sm transition cursor-pointer"
                        >
                            <span x-show="!generating">Buat Mailbox Pertama</span>
                            <span x-show="generating" x-cloak>Membuat...</span>
                        </button>

                        <div class="my-5 flex items-center gap-3 text-xs text-[#5f6368] dark:text-[#9aa0a6]">
                            <div class="flex-1 h-px bg-[#e8eaed] dark:bg-[#3c4043]"></div>
                            <span>atau</span>
                            <div class="flex-1 h-px bg-[#e8eaed] dark:bg-[#3c4043]"></div>
                        </div>

                        <button
                            type="button"
                            @click="showLookupModal = true"
                            class="w-full h-11 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30] text-sm font-medium text-[#0b57d0] dark:text-[#a8c7fa] transition cursor-pointer"
                        >
                            Cek Inbox via Alamat Email
                        </button>
                    </div>
                </div>
            </template>

            <!-- Active Mailbox Workspace -->
            <template x-if="activeToken">
                <div class="flex-1 min-w-0 flex overflow-hidden">

                    <!-- Mail List Column -->
                    <section
                        class="w-full md:w-[42%] md:min-w-[340px] md:max-w-[480px] shrink-0 md:border-r border-[#f1f3f4] dark:border-[#2d2e30] bg-white dark:bg-[#1e1f20] flex-col min-w-0 min-h-0 overflow-hidden"
                        :class="selectedEmail ? 'hidden md:flex' : 'flex'"
                    >
                        <!-- Thin Active Mailbox Sub-header -->
                        <div class="px-3 md:px-4 py-2 bg-[#f6f8fc]/70 dark:bg-[#262729] border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between gap-2 shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="mailboxInfo?.address || activeMailbox()?.address"></span>
                                    <button
                                        type="button"
                                        @click="openRenameModal()"
                                        title="Ubah nama email"
                                        aria-label="Ubah nama email"
                                        class="h-6 w-6 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 shrink-0 transition cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </button>
                                    <span x-show="mailboxInfo?.visibility === 'private'" x-cloak class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 shrink-0">Private</span>
                                </div>
                                <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6] flex items-center gap-2">
                                    <span x-text="formatExpiry(mailboxInfo?.expires_at)"></span>
                                    <span x-show="(mailboxInfo?.aliases || []).length > 0" x-cloak class="text-[10px] text-[#0b57d0] dark:text-[#a8c7fa]" x-text="'+' + (mailboxInfo?.aliases || []).length + ' alias'"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-0.5 shrink-0">
                                <button
                                    type="button"
                                    @click="copyAddress()"
                                    title="Salin alamat"
                                    aria-label="Salin alamat"
                                    class="px-2.5 py-1 rounded-full text-xs font-medium bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-[#1f1f1f] dark:text-[#e3e3e3] hover:bg-[#eaf1fb] dark:hover:bg-[#3c4043] transition cursor-pointer"
                                >
                                    Salin
                                </button>
                                <button
                                    type="button"
                                    @click="openShareModal()"
                                    title="Bagikan Inbox (Read-Only + QR)"
                                    aria-label="Bagikan Inbox"
                                    class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#c4c7c5] hover:bg-black/5 dark:hover:bg-white/10 transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    @click="showSettingsModal = true"
                                    title="Pengaturan Mailbox"
                                    aria-label="Pengaturan Mailbox"
                                    class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#c4c7c5] hover:bg-black/5 dark:hover:bg-white/10 transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Mobile Horizontal Label Chips -->
                        <div class="md:hidden px-3 py-2 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center gap-1.5 overflow-x-auto shrink-0">
                            <template x-for="tab in [{k:'inbox',l:'Semua'},{k:'sent',l:'Terkirim'},{k:'otp',l:'OTP'},{k:'important',l:'Penting'},{k:'promo',l:'Promo'},{k:'starred',l:'Bintang'},{k:'trash',l:'Sampah'}]" :key="tab.k">
                                <button
                                    type="button"
                                    @click="setFolder(tab.k)"
                                    class="px-3 py-1 rounded-full text-xs font-medium shrink-0 transition cursor-pointer"
                                    :class="currentFolder === tab.k
                                        ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-semibold'
                                        : 'bg-[#f1f3f4] dark:bg-[#2d2e30] text-[#444746] dark:text-[#c4c7c5]'"
                                    x-text="tab.l"
                                ></button>
                            </template>
                        </div>

                        <!-- Bulk Action Toolbar (when emails selected) -->
                        <div
                            x-show="selectedIds.length > 0"
                            x-cloak
                            class="h-11 px-3 bg-[#d3e3fd]/60 dark:bg-[#0842a0]/50 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between gap-2 shrink-0"
                        >
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#001d35] dark:text-[#d3e3fd]">
                                <input type="checkbox" :checked="selectedIds.length === emails.length && emails.length > 0" @change="toggleSelectAll()" class="rounded cursor-pointer">
                                <span x-text="selectedIds.length + ' dipilih'"></span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="runBulk('mark_read')" class="px-2 py-1 rounded-full text-[11px] font-medium hover:bg-black/10 dark:hover:bg-white/10 cursor-pointer">Baca</button>
                                <button type="button" @click="runBulk('star')" class="px-2 py-1 rounded-full text-[11px] font-medium hover:bg-black/10 dark:hover:bg-white/10 cursor-pointer">Bintang</button>
                                <template x-if="currentFolder !== 'trash'">
                                    <button type="button" @click="runBulk('delete')" class="px-2 py-1 rounded-full text-[11px] font-medium text-red-700 dark:text-red-300 hover:bg-red-500/10 cursor-pointer">Hapus</button>
                                </template>
                                <template x-if="currentFolder === 'trash'">
                                    <div class="flex items-center gap-1">
                                        <button type="button" @click="runBulk('restore')" class="px-2 py-1 rounded-full text-[11px] font-medium text-[#0b57d0] dark:text-[#a8c7fa] cursor-pointer">Pulihkan</button>
                                        <button type="button" @click="runBulk('force_delete')" class="px-2 py-1 rounded-full text-[11px] font-medium text-red-700 dark:text-red-300 cursor-pointer">Permanen</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Standard List Toolbar -->
                        <div
                            x-show="selectedIds.length === 0"
                            class="h-11 px-3 flex items-center justify-between border-b border-[#f1f3f4] dark:border-[#2d2e30] shrink-0"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <input
                                    type="checkbox"
                                    x-show="emails.length > 0"
                                    :checked="selectedIds.length === emails.length && emails.length > 0"
                                    @change="toggleSelectAll()"
                                    title="Pilih semua"
                                    class="rounded border-slate-300 dark:border-slate-600 cursor-pointer"
                                >
                                <h2 class="text-sm font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="folderTitle()"></h2>
                                <span class="text-xs text-[#5f6368] dark:text-[#9aa0a6] shrink-0" x-text="emails.length"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    @click="toggleThreads()"
                                    class="px-2 py-1 rounded-full text-[11px] font-medium transition cursor-pointer"
                                    :class="groupThreads ? 'bg-[#d3e3fd] text-[#001d35] dark:bg-[#0842a0] dark:text-[#d3e3fd]' : 'text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30]'"
                                    title="Kelompokkan percakapan"
                                >
                                    Thread
                                </button>
                                <button
                                    type="button"
                                    x-show="currentFolder === 'trash' && emails.length > 0"
                                    x-cloak
                                    @click="emptyTrash()"
                                    class="text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 px-2 py-1 rounded-full transition cursor-pointer"
                                >
                                    Kosongkan
                                </button>
                                <button
                                    type="button"
                                    @click="refreshAll()"
                                    title="Muat ulang daftar"
                                    class="h-8 w-8 rounded-full flex items-center justify-center text-[#444746] dark:text-[#9aa0a6] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" :class="loading && 'animate-spin'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Email List -->
                        <div class="flex-1 min-h-0 overflow-y-auto gmail-scroll pb-20 md:pb-0">
                            <template x-if="emails.length === 0 && !loading">
                                <div class="py-16 px-6 text-center text-[#5f6368] dark:text-[#9aa0a6]">
                                    <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="text-sm" x-text="searchQuery ? 'Tidak ada email yang cocok.' : 'Belum ada email di folder ini.'"></p>
                                </div>
                            </template>

                            <template x-for="email in emails" :key="email.id">
                                <div>
                                    <!-- Desktop Single-Line Gmail Row (>= md) -->
                                    <div
                                        @click="openEmail(email.id)"
                                        class="hidden md:flex group items-center gap-2 h-11 px-2.5 border-b border-[#f1f3f4] dark:border-[#2d2e30] cursor-pointer hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30] transition min-w-0"
                                        :class="[
                                            selectedEmail?.id === email.id
                                                ? 'bg-[#d3e3fd]/50 dark:bg-[#0842a0]/40'
                                                : (!email.is_read ? 'bg-white dark:bg-[#1e1f20]' : 'bg-[#f9fbfd]/60 dark:bg-transparent')
                                        ]"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="selectedIds.includes(email.id)"
                                            @click.stop="toggleSelectId(email.id)"
                                            class="rounded border-slate-300 dark:border-slate-600 shrink-0 cursor-pointer"
                                        >
                                        <button
                                            type="button"
                                            @click.stop="toggleStar(email.id)"
                                            class="h-7 w-7 rounded-full flex items-center justify-center hover:bg-black/5 dark:hover:bg-white/10 shrink-0 transition cursor-pointer"
                                            :class="email.is_starred ? 'text-[#f4b400] dark:text-[#fdd663]' : 'text-[#b0b5ba] dark:text-[#5f6368] hover:text-[#f4b400]'"
                                        >
                                            <svg class="w-4 h-4" :fill="email.is_starred ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                            </svg>
                                        </button>

                                        <span
                                            class="w-[110px] shrink-0 truncate text-[13px]"
                                            :class="!email.is_read ? 'font-bold text-[#1f1f1f] dark:text-[#e3e3e3]' : 'font-normal text-[#5f6368] dark:text-[#c4c7c5]'"
                                            x-text="email.sender_name"
                                        ></span>

                                        <div class="flex-1 min-w-0 flex items-center gap-1.5 overflow-hidden">
                                            <span
                                                class="truncate text-[13px] text-[#1f1f1f] dark:text-[#e3e3e3]"
                                                :class="!email.is_read ? 'font-bold' : 'font-normal'"
                                                x-text="email.subject"
                                            ></span>
                                            <span
                                                x-show="email.thread_count > 1"
                                                x-text="email.thread_count"
                                                class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-[#e8eaed] dark:bg-[#3c4043] text-[#444746] dark:text-[#e3e3e3] shrink-0"
                                            ></span>
                                            <button
                                                type="button"
                                                x-show="email.otp_code"
                                                @click.stop="copyOtp(email.otp_code)"
                                                class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 hover:bg-emerald-200 shrink-0 cursor-pointer"
                                                x-text="'OTP ' + email.otp_code"
                                                title="Klik untuk salin OTP"
                                            ></button>
                                        </div>

                                        <span x-show="email.has_attachments" title="Ada lampiran" class="text-[#5f6368] dark:text-[#9aa0a6] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                            </svg>
                                        </span>

                                        <span
                                            class="shrink-0 text-[11.5px] w-[52px] text-right"
                                            :class="!email.is_read ? 'font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]' : 'text-[#5f6368] dark:text-[#9aa0a6]'"
                                            x-text="formatTime(email.received_at)"
                                        ></span>
                                    </div>

                                    <!-- Mobile Gmail Card (< md) -->
                                    <div
                                        @click="openEmail(email.id)"
                                        class="flex md:hidden items-start gap-3 px-3.5 py-3 border-b border-[#f1f3f4] dark:border-[#2d2e30] cursor-pointer active:bg-[#e8f0fe] dark:active:bg-[#2d2e30] transition"
                                        :class="!email.is_read ? 'bg-white dark:bg-[#1e1f20]' : 'bg-[#f9fbfd]/40 dark:bg-transparent'"
                                    >
                                        <!-- Circular Avatar (tap toggles select if already selecting) -->
                                        <div
                                            @click.stop="toggleSelectId(email.id)"
                                            class="h-10 w-10 rounded-full shrink-0 flex items-center justify-center text-xs font-bold mt-0.5 transition"
                                            :class="selectedIds.includes(email.id)
                                                ? 'bg-[#0b57d0] text-white'
                                                : (email.is_admin_message ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' : 'bg-[#1a73e8]/15 text-[#1a73e8] dark:bg-[#a8c7fa]/20 dark:text-[#a8c7fa]')"
                                        >
                                            <span x-show="!selectedIds.includes(email.id)" x-text="initials(email.sender_name, email.sender_email)"></span>
                                            <svg x-show="selectedIds.includes(email.id)" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <!-- Row 1: Sender + Time -->
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span x-show="!email.is_read" class="w-2 h-2 rounded-full bg-[#0b57d0] shrink-0"></span>
                                                    <span
                                                        class="text-sm truncate"
                                                        :class="!email.is_read ? 'font-bold text-[#1f1f1f] dark:text-[#e3e3e3]' : 'font-normal text-[#5f6368] dark:text-[#c4c7c5]'"
                                                        x-text="email.sender_name"
                                                    ></span>
                                                </div>
                                                <span
                                                    class="text-[11px] shrink-0"
                                                    :class="!email.is_read ? 'font-semibold text-[#0b57d0] dark:text-[#a8c7fa]' : 'text-[#5f6368] dark:text-[#9aa0a6]'"
                                                    x-text="formatTime(email.received_at)"
                                                ></span>
                                            </div>

                                            <!-- Row 2: Subject + Star -->
                                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                                <p
                                                    class="text-[13.5px] truncate text-[#1f1f1f] dark:text-[#e3e3e3]"
                                                    :class="!email.is_read ? 'font-semibold' : 'font-normal'"
                                                    x-text="email.subject"
                                                ></p>
                                                <button
                                                    type="button"
                                                    @click.stop="toggleStar(email.id)"
                                                    class="p-1 -mr-1 shrink-0"
                                                    :class="email.is_starred ? 'text-[#f4b400] dark:text-[#fdd663]' : 'text-[#b0b5ba] dark:text-[#5f6368]'"
                                                >
                                                    <svg class="w-4 h-4" :fill="email.is_starred ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                                    </svg>
                                                </button>
                                            </div>

                                            <!-- Row 3: 2-line Snippet -->
                                            <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] line-clamp-2 mt-0.5 leading-snug" x-text="email.preview"></p>

                                            <!-- Chips: OTP + Label + Admin -->
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5" x-show="email.otp_code || email.is_admin_message || email.is_internal || (email.label && email.label !== 'inbox')">
                                                <button
                                                    type="button"
                                                    x-show="email.otp_code"
                                                    @click.stop="copyOtp(email.otp_code)"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 cursor-pointer"
                                                >
                                                    <span x-text="'OTP: ' + email.otp_code"></span>
                                                    <span>Salin</span>
                                                </button>
                                                <span x-show="email.label && email.label !== 'inbox' && email.label !== 'otp'" class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#eaf1fb] text-[#001d35] dark:bg-[#2d2e30] dark:text-[#c4c7c5] uppercase" x-text="email.label"></span>
                                                <span x-show="email.is_admin_message" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">Admin</span>
                                                <span x-show="email.is_internal" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-200">Internal</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                    <!-- Reading Pane -->
                    <section
                        class="flex-1 flex-col bg-white dark:bg-[#1e1f20] min-w-0 w-full overflow-hidden"
                        :class="selectedEmail ? 'flex' : 'hidden md:flex'"
                    >
                        <template x-if="!selectedEmail">
                            <div class="flex-1 flex flex-col items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] p-8 text-center">
                                <svg class="w-12 h-12 mb-3 opacity-35" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                                <p class="text-sm font-medium">Pilih email untuk membaca isinya</p>
                            </div>
                        </template>

                        <template x-if="selectedEmail">
                            <div class="flex-1 flex flex-col min-h-0 min-w-0">
                                <!-- Reading Pane Top Toolbar -->
                                <div class="min-h-12 px-3 md:px-5 py-1.5 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex flex-wrap items-center justify-between gap-2 shrink-0">
                                    <div class="flex items-center gap-1">
                                        <!-- Mobile Back Button -->
                                        <button
                                            type="button"
                                            @click="closeSelectedEmail()"
                                            class="md:hidden h-9 w-9 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] cursor-pointer"
                                            aria-label="Kembali ke daftar"
                                        >
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            @click="toggleStar(selectedEmail.id)"
                                            class="h-9 w-9 rounded-full flex items-center justify-center hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] transition cursor-pointer"
                                            :class="selectedEmail.is_starred ? 'text-[#f4b400] dark:text-[#fdd663]' : 'text-[#444746] dark:text-[#9aa0a6]'"
                                            title="Bintangi"
                                        >
                                            <svg class="w-5 h-5" :fill="selectedEmail.is_starred ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                            </svg>
                                        </button>

                                        <template x-if="!selectedEmail.is_deleted">
                                            <button
                                                type="button"
                                                @click="softDelete(selectedEmail.id)"
                                                class="h-8 px-2.5 rounded-full text-xs font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] hover:text-red-600 transition cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </template>

                                        <template x-if="selectedEmail.is_deleted">
                                            <div class="flex items-center gap-1">
                                                <button type="button" @click="restore(selectedEmail.id)" class="h-8 px-2.5 rounded-full text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:bg-[#eaf1fb] cursor-pointer">Pulihkan</button>
                                                <button type="button" @click="forceDelete(selectedEmail.id)" class="h-8 px-2.5 rounded-full text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 cursor-pointer">Permanen</button>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Suite Actions: Compact Gmail Icon Buttons -->
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="runAiSummarize()"
                                            :disabled="aiSummaryLoading"
                                            title="Ringkas dengan SAHAJA AI"
                                            aria-label="Ringkas dengan SAHAJA AI"
                                            class="h-9 px-2.5 lg:px-3 rounded-full flex items-center gap-1.5 text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:bg-[#eaf1fb] dark:hover:bg-[#2d2e30] disabled:opacity-60 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4 shrink-0" :class="aiSummaryLoading && 'animate-spin'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                            </svg>
                                            <span class="hidden lg:inline" x-text="aiSummaryLoading ? 'Meringkas...' : 'Ringkas AI'"></span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="runAiPhishing()"
                                            :disabled="aiPhishingLoading"
                                            title="Cek Phishing"
                                            aria-label="Cek Phishing"
                                            class="h-9 w-9 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] disabled:opacity-60 transition cursor-pointer"
                                        >
                                            <svg class="w-[18px] h-[18px]" :class="aiPhishingLoading && 'animate-pulse'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            @click="saveEmailToCloud()"
                                            :disabled="cloudSaving"
                                            title="Simpan ke Cloud Sahaja"
                                            aria-label="Simpan ke Cloud Sahaja"
                                            class="h-9 w-9 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] disabled:opacity-60 transition cursor-pointer"
                                        >
                                            <svg class="w-[18px] h-[18px]" :class="cloudSaving && 'animate-pulse text-[#0b57d0]'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Burn After Read Notice -->
                                <div x-show="selectedEmail.burn_after_read" x-cloak class="px-5 py-1.5 bg-amber-50 dark:bg-amber-950/50 border-b border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200 flex items-center justify-between">
                                    <span>Mode Burn-After-Read aktif: email akan terhapus otomatis saat ditutup.</span>
                                    <button type="button" @click="closeSelectedEmail()" class="underline font-semibold cursor-pointer">Tutup & Hancurkan</button>
                                </div>

                                <!-- Subject, OTP Quick Copy, Sender Meta -->
                                <div class="px-4 md:px-6 pt-4 pb-3 shrink-0 space-y-3">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 class="text-lg md:text-[22px] font-normal text-[#1f1f1f] dark:text-[#e3e3e3] leading-snug break-words" x-text="selectedEmail.subject"></h2>
                                        <span x-show="selectedEmail.is_admin_message" class="px-2 py-0.5 text-[11px] font-semibold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">Admin</span>
                                        <span x-show="selectedEmail.is_internal" class="px-2 py-0.5 text-[11px] font-semibold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-200">Internal</span>
                                    </div>

                                    <!-- OTP Quick Copy Banner -->
                                    <div x-show="selectedEmail.otp_code" x-cloak class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800">
                                        <span class="text-xs font-medium text-emerald-800 dark:text-emerald-200">Kode OTP terdeteksi:</span>
                                        <span class="font-mono font-bold text-sm text-emerald-900 dark:text-emerald-100" x-text="selectedEmail.otp_code"></span>
                                        <button
                                            type="button"
                                            @click="copyOtp(selectedEmail.otp_code)"
                                            class="px-2.5 py-0.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                                        >
                                            Salin OTP
                                        </button>
                                    </div>

                                    <!-- Sender Row -->
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0 flex-1">
                                            <div
                                                class="h-10 w-10 rounded-full shrink-0 flex items-center justify-center text-sm font-semibold text-white"
                                                :class="selectedEmail.is_admin_message ? 'bg-amber-600' : 'bg-[#1a73e8]'"
                                                x-text="initials(selectedEmail.sender_name, selectedEmail.sender_email)"
                                            ></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-baseline gap-2 flex-wrap">
                                                    <span class="text-sm font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="selectedEmail.sender_name"></span>
                                                    <span class="text-xs text-[#5f6368] dark:text-[#9aa0a6] truncate" x-text="selectedEmail.sender_email ? '<' + selectedEmail.sender_email + '>' : ''"></span>
                                                </div>
                                                <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6]" x-text="formatFullDate(selectedEmail.received_at)"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- AI Summary & Phishing Collapsible Panels -->
                                    <div x-show="aiSummaryResult" x-cloak class="p-3 rounded-xl bg-[#f6f8fc] dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-xs space-y-1">
                                        <div class="font-semibold text-[#0b57d0] dark:text-[#a8c7fa]">Ringkasan AI</div>
                                        <p class="text-[#1f1f1f] dark:text-[#e3e3e3] whitespace-pre-wrap" x-text="aiSummaryResult?.summary || aiSummaryResult?.message"></p>
                                    </div>

                                    <div x-show="aiPhishingResult" x-cloak class="p-3 rounded-xl border text-xs space-y-1"
                                        :class="aiPhishingResult?.level === 'high' ? 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200' : (aiPhishingResult?.level === 'medium' ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200' : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200')"
                                    >
                                        <div class="font-semibold" x-text="'Skor Risiko Phishing: ' + (aiPhishingResult?.score ?? '-') + '/100'"></div>
                                        <template x-for="r in (aiPhishingResult?.reasons || [])" :key="r">
                                            <div x-text="'• ' + r"></div>
                                        </template>
                                        <div x-show="aiPhishingResult?.ai_note" x-text="aiPhishingResult?.ai_note" class="italic opacity-80"></div>
                                    </div>

                                    <!-- Attachments -->
                                    <div x-show="(selectedEmail.attachments || []).length > 0" x-cloak class="flex flex-wrap gap-2">
                                        <template x-for="att in (selectedEmail.attachments || [])" :key="att.index">
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] text-xs">
                                                <span class="truncate max-w-[160px] font-medium" x-text="att.name"></span>
                                                <span class="text-[#5f6368] dark:text-[#9aa0a6]" x-text="att.size_kb + ' KB'"></span>
                                                <button
                                                    type="button"
                                                    x-show="att.downloadable"
                                                    @click="downloadAttachment(selectedEmail.id, att.index, att.name)"
                                                    class="text-[#0b57d0] dark:text-[#a8c7fa] font-semibold hover:underline cursor-pointer"
                                                >
                                                    Unduh
                                                </button>
                                                <span x-show="!att.downloadable" class="text-[10px] text-amber-600 dark:text-amber-400">Terlalu besar</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Sandboxed Iframe Body (Strict XSS Protection: empty sandbox="") -->
                                <div class="flex-1 min-h-0 px-3 pb-3 md:px-6 md:pb-4">
                                    <iframe
                                        :srcdoc="buildSrcdoc(selectedEmail)"
                                        sandbox=""
                                        referrerpolicy="no-referrer"
                                        class="w-full h-full border-0 rounded-xl bg-white"
                                        title="Email content"
                                    ></iframe>
                                </div>
                            </div>
                        </template>
                    </section>
                </div>
            </template>
        </main>
    </div>

    <!-- Mobile FAB Menu (Tulis Email + Mailbox Baru) -->
    <div x-show="activeToken && !selectedEmail" x-cloak class="md:hidden fixed bottom-5 right-5 z-30 flex flex-col items-end gap-2" @click.outside="showMobileFabMenu = false">
        <div x-show="showMobileFabMenu" x-transition class="flex flex-col items-end gap-2 mb-1">
            <button
                type="button"
                @click="openCompose()"
                class="px-4 py-2.5 rounded-full shadow-lg bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-xs font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] flex items-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 text-[#0b57d0] dark:text-[#a8c7fa]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                <span>Tulis Email</span>
            </button>
            <button
                type="button"
                @click="showMobileFabMenu = false; showGenerateModal = true"
                class="px-4 py-2.5 rounded-full shadow-lg bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-xs font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] flex items-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 text-[#0b57d0] dark:text-[#a8c7fa]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Mailbox Baru</span>
            </button>
        </div>

        <button
            type="button"
            @click="showMobileFabMenu = !showMobileFabMenu"
            title="Aksi Cepat"
            class="h-14 w-14 rounded-2xl shadow-lg bg-[#c2e7ff] dark:bg-[#004a77] text-[#001d35] dark:text-[#d3e3fd] hover:bg-[#a8d8ff] flex items-center justify-center transition cursor-pointer"
        >
            <svg class="w-6 h-6 transition-transform" :class="showMobileFabMenu && 'rotate-45'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
        </button>
    </div>

    <!-- Generate Mailbox Modal -->
    <div
        x-show="showGenerateModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showGenerateModal = false"
        @keydown.escape.window="showGenerateModal = false"
    >
        <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]">Buat Mailbox Baru</h3>
                <button type="button" @click="showGenerateModal = false" class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">Masa Aktif</label>
                <select x-model="selectedLifespan" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm">
                    <option value="1h">1 jam</option>
                    <option value="1d">1 hari</option>
                    <option value="7d" :disabled="!isLoggedIn" x-text="isLoggedIn ? '7 hari' : '7 hari (Khusus SAHAJA ID)'"></option>
                    <option value="30d" :disabled="!isLoggedIn" x-text="isLoggedIn ? '30 hari' : '30 hari (Khusus SAHAJA ID)'"></option>
                    <option value="forever" :disabled="!isLoggedIn" x-text="isLoggedIn ? 'Selamanya' : 'Selamanya (Khusus SAHAJA ID)'"></option>
                </select>
                <div x-show="!isLoggedIn" class="mt-1.5 text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">
                    Butuh 7 hari–selamanya? <a href="/auth/sahaja-id/redirect" class="text-[#0b57d0] dark:text-[#a8c7fa] font-semibold hover:underline">Masuk dengan SAHAJA ID</a>.
                </div>
                <p x-show="generateError" x-cloak class="mt-1.5 text-xs text-red-600 dark:text-red-400" x-text="generateError"></p>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">Visibilitas Lookup</label>
                <select x-model="newVisibility" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm">
                    <option value="public">Public (bisa dicek via alamat)</option>
                    <option value="private">Private (butuh token / PIN)</option>
                </select>
            </div>

            <div x-show="newVisibility === 'private'" x-cloak>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">PIN Opsional (4-16 karakter)</label>
                <input type="password" x-model="newPin" placeholder="Opsional untuk buka via lookup" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm">
            </div>

            <label class="flex items-center gap-2 text-xs text-[#444746] dark:text-[#c4c7c5] cursor-pointer">
                <input type="checkbox" x-model="newBurnAfterRead" class="rounded">
                <span>Burn-After-Read (hapus email otomatis setelah dibaca)</span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="showGenerateModal = false" class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#3c4043] cursor-pointer">Batal</button>
                <button type="button" @click="generateMailbox(selectedLifespan)" :disabled="generating" class="px-5 py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white text-sm font-semibold cursor-pointer">
                    <span x-show="!generating">Generate</span>
                    <span x-show="generating" x-cloak>Membuat...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Lookup Inbox Modal -->
    <div
        x-show="showLookupModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showLookupModal = false"
        @keydown.escape.window="showLookupModal = false"
    >
        <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold">Cek Inbox via Alamat</h3>
                <button type="button" @click="showLookupModal = false" class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] hover:bg-black/5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">Alamat Email</label>
                <input
                    type="text"
                    x-model="lookupAddress"
                    @keydown.enter="submitLookup()"
                    placeholder="contoh: abc123&#64;{{ config('tempmail.domain') }}"
                    class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm"
                >
            </div>

            <div x-show="lookupNeedsPin" x-cloak>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">PIN Mailbox Private</label>
                <input
                    type="password"
                    x-model="lookupPin"
                    @keydown.enter="submitLookup()"
                    placeholder="Masukkan PIN..."
                    class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm"
                >
            </div>

            <p x-show="lookupError" x-cloak class="text-xs text-red-600 dark:text-red-400" x-text="lookupError"></p>

            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="showLookupModal = false" class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#3c4043] cursor-pointer">Batal</button>
                <button type="button" @click="submitLookup()" :disabled="lookupLoading" class="px-5 py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white text-sm font-semibold cursor-pointer">
                    <span x-show="!lookupLoading">Cek Inbox</span>
                    <span x-show="lookupLoading" x-cloak>Mencari...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Mailbox Settings Modal -->
    <div
        x-show="showSettingsModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showSettingsModal = false"
        @keydown.escape.window="showSettingsModal = false"
    >
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6 space-y-4 max-h-[90dvh] overflow-y-auto gmail-scroll">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold">Pengaturan Mailbox</h3>
                <button type="button" @click="showSettingsModal = false" class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] hover:bg-black/5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">Visibilitas</label>
                    <select x-model="settingsVisibility" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm">
                        <option value="public">Public</option>
                        <option value="private">Private</option>
                    </select>
                </div>

                <div x-show="settingsVisibility === 'private'">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1">Set / Ubah PIN (opsional)</label>
                    <input type="password" x-model="settingsPin" placeholder="Minimal 4 karakter" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm">
                </div>

                <label class="flex items-center gap-2 text-xs cursor-pointer">
                    <input type="checkbox" x-model="settingsBurnAfterRead" class="rounded">
                    <span>Aktifkan Burn-After-Read</span>
                </label>

                <button type="button" @click="saveSettings()" :disabled="settingsSaving" class="w-full py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-xs font-semibold cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>

            <!-- Extend Expiry -->
            <div x-show="mailboxInfo && mailboxInfo.lifespan !== 'forever'" class="pt-3 border-t border-[#f1f3f4] dark:border-[#3c4043] space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold">Perpanjang Masa Aktif</span>
                    <span class="text-[#5f6368] dark:text-[#9aa0a6]" x-text="(mailboxInfo?.extended_count || 0) + '/' + (mailboxInfo?.max_extend_count || 5) + 'x'"></span>
                </div>
                <div class="flex items-center gap-2">
                    <select x-model="extendLifespan" class="flex-1 h-9 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-xs">
                        <option value="1h">+1 jam</option>
                        <option value="1d">+1 hari</option>
                        <option value="7d">+7 hari</option>
                        <option value="30d">+30 hari</option>
                    </select>
                    <button type="button" @click="extendMailbox()" class="px-4 h-9 rounded-full bg-[#c2e7ff] dark:bg-[#004a77] text-[#001d35] dark:text-[#d3e3fd] text-xs font-semibold cursor-pointer">Perpanjang</button>
                </div>
            </div>

            <!-- Rotate & Token Copy -->
            <div class="pt-3 border-t border-[#f1f3f4] dark:border-[#3c4043] flex flex-wrap gap-2">
                <button type="button" @click="rotateMailboxAddress()" class="flex-1 py-2 px-3 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] text-xs font-medium hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043] cursor-pointer">Rotasi Alamat</button>
                <button type="button" @click="copyToken()" class="flex-1 py-2 px-3 rounded-full border border-[#e0e3e7] dark:border-[#3c4043] text-xs font-medium hover:bg-[#f2f6fc] dark:hover:bg-[#3c4043] cursor-pointer">Salin Token</button>
            </div>
        </div>
    </div>

    <!-- Share Read-Only + QR Modal -->
    <div
        x-show="showShareModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showShareModal = false"
        @keydown.escape.window="showShareModal = false"
    >
        <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6 text-center space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold">Bagikan Inbox (Read-Only)</h3>
                <button type="button" @click="showShareModal = false" class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] hover:bg-black/5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex justify-center">
                <canvas id="shareQrCanvas" class="rounded-xl bg-white p-2 border border-[#e0e3e7]"></canvas>
            </div>

            <input type="text" readonly :value="shareUrl" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-xs select-all">

            <button type="button" @click="copyShareLink()" class="w-full py-2.5 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-xs font-semibold cursor-pointer">
                Salin Link Share
            </button>
        </div>
    </div>

    <!-- Floating Gmail Compose Window (Desktop floating bottom-right / Mobile fullscreen) -->
    <div
        x-show="showComposeModal"
        x-cloak
        x-transition
        class="fixed z-[95] inset-0 md:inset-auto md:bottom-0 md:right-4 md:w-[480px] md:max-w-[95vw] bg-white dark:bg-[#1e1f20] md:rounded-t-2xl shadow-2xl border border-[#e0e3e7] dark:border-[#3c4043] flex flex-col overflow-hidden"
        :class="composeMinimized ? 'md:h-12' : 'md:h-[520px] md:max-h-[85vh]'"
        @keydown.escape.window="showComposeModal = false"
    >
        <!-- Header Bar -->
        <div class="h-12 px-4 bg-[#f2f6fc] dark:bg-[#2d2e30] border-b border-[#e8eaed] dark:border-[#3c4043] flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
                <button type="button" @click="showComposeModal = false" class="md:hidden p-1 -ml-1 rounded-full text-[#444746] dark:text-[#c4c7c5] cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <span class="text-sm font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]">Pesan Baru</span>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" @click="composeMinimized = !composeMinimized" class="hidden md:flex h-7 w-7 rounded-full items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer" title="Minimize">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                </button>
                <button type="button" @click="showComposeModal = false" class="hidden md:flex h-7 w-7 rounded-full items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer" title="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Compose Body -->
        <div x-show="!composeMinimized" class="flex-1 min-h-0 flex flex-col">
            <div class="px-4 py-2 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center gap-2 text-xs">
                <span class="text-[#5f6368] dark:text-[#9aa0a6] shrink-0">Dari</span>
                <span class="font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="mailboxInfo?.address || activeMailbox()?.address"></span>
            </div>
            <div class="px-4 py-2 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center gap-2">
                <span class="text-xs text-[#5f6368] dark:text-[#9aa0a6] shrink-0">Kepada</span>
                <input
                    type="text"
                    x-model="composeTo"
                    placeholder="email&#64;{{ config('tempmail.domain') }} (pisahkan koma jika lebih dari satu)"
                    class="flex-1 bg-transparent border-0 outline-none text-sm text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#9aa0a6]"
                >
            </div>
            <div class="px-4 py-2 border-b border-[#f1f3f4] dark:border-[#2d2e30]">
                <input
                    type="text"
                    x-model="composeSubject"
                    placeholder="Subjek"
                    class="w-full bg-transparent border-0 outline-none text-sm text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#9aa0a6]"
                >
            </div>
            <textarea
                x-model="composeBody"
                placeholder="Tulis pesan Anda di sini..."
                class="flex-1 w-full p-4 bg-transparent border-0 outline-none resize-none text-sm leading-relaxed text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#9aa0a6]"
            ></textarea>

            <div x-show="composeError" x-cloak class="px-4 py-2 bg-red-50 dark:bg-red-950/50 text-xs text-red-700 dark:text-red-300 border-t border-red-200 dark:border-red-800" x-text="composeError"></div>

            <div class="px-4 py-3 border-t border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between shrink-0">
                <button
                    type="button"
                    @click="sendComposeEmail()"
                    :disabled="composeSending"
                    class="px-6 h-10 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    <span x-show="!composeSending">Kirim</span>
                    <span x-show="composeSending" x-cloak>Mengirim...</span>
                </button>
                <span class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">Internal &#64;{{ config('tempmail.domain') }} instan</span>
            </div>
        </div>
    </div>

    <!-- Rename Email (Local Part) Modal -->
    <div
        x-show="showRenameModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[92] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showRenameModal = false"
        @keydown.escape.window="showRenameModal = false"
    >
        <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold">Ubah Nama Email</h3>
                <button type="button" @click="showRenameModal = false" class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] hover:bg-black/5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Alamat Baru</label>
                <div class="flex items-center rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] overflow-hidden focus-within:border-[#0b57d0]">
                    <input
                        type="text"
                        x-model="renameLocalPart"
                        @keydown.enter="submitRename()"
                        placeholder="nama.baru"
                        class="flex-1 min-w-0 h-10 px-3 bg-transparent border-0 outline-none text-sm"
                    >
                    <span class="px-3 text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6] border-l border-[#e0e3e7] dark:border-[#3c4043] shrink-0">&#64;{{ config('tempmail.domain') }}</span>
                </div>
                <p class="mt-2 text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">Alamat lama tetap aktif sebagai alias selama mailbox belum kedaluwarsa.</p>
            </div>

            <div x-show="(mailboxInfo?.aliases || []).length > 0" x-cloak class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">
                <span class="font-semibold">Alias aktif:</span>
                <span x-text="(mailboxInfo?.aliases || []).join(', ')"></span>
            </div>

            <p x-show="renameError" x-cloak class="text-xs text-red-600 dark:text-red-400" x-text="renameError"></p>

            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="showRenameModal = false" class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#c4c7c5] cursor-pointer">Batal</button>
                <button type="button" @click="submitRename()" :disabled="renameSaving" class="px-5 py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white text-sm font-semibold cursor-pointer">
                    <span x-show="!renameSaving">Simpan</span>
                    <span x-show="renameSaving" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Custom Confirm Modal -->
    <div
        x-show="confirmModal.show"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="closeConfirm()"
        @keydown.escape.window="confirmModal.show && closeConfirm()"
    >
        <div class="max-w-md w-full rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] p-6 shadow-2xl" role="dialog" aria-modal="true">
            <div class="flex items-start gap-3">
                <div
                    class="w-10 h-10 rounded-full shrink-0 flex items-center justify-center"
                    :class="confirmModal.danger ? 'bg-red-100 text-red-600 dark:bg-red-950/70 dark:text-red-400' : 'bg-[#d3e3fd] text-[#0b57d0] dark:bg-[#0842a0]/60 dark:text-[#a8c7fa]'"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]" x-text="confirmModal.title"></h3>
                    <p class="mt-1.5 text-sm text-[#5f6368] dark:text-[#c4c7c5] leading-relaxed" x-text="confirmModal.message"></p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <button type="button" @click="closeConfirm()" class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#e3e3e3] bg-[#f1f3f4] dark:bg-[#3c4043] hover:bg-[#e2e7eb] dark:hover:bg-[#4a4d51] transition cursor-pointer" x-text="confirmModal.cancelText"></button>
                <button type="button" @click="runConfirm()" class="px-5 py-2 rounded-full text-sm font-semibold text-white transition cursor-pointer" :class="confirmModal.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-[#0b57d0] hover:bg-[#0842a0]'" x-text="confirmModal.confirmText"></button>
            </div>
        </div>
    </div>

    <!-- Manual Copy Fallback Modal (Zero browser alert/prompt) -->
    <div
        x-show="manualCopyModal.show"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[105] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="closeManualCopy()"
        @keydown.escape.window="manualCopyModal.show && closeManualCopy()"
    >
        <div class="max-w-sm w-full rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] p-6 shadow-2xl space-y-4">
            <h3 class="text-base font-semibold" x-text="manualCopyModal.title"></h3>
            <input type="text" readonly :value="manualCopyModal.text" class="w-full h-10 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 text-sm select-all">
            <div class="flex justify-end">
                <button type="button" @click="closeManualCopy()" class="px-5 py-2 rounded-full bg-[#0b57d0] text-white text-xs font-semibold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div
        x-show="toast.show"
        x-cloak
        x-transition
        class="fixed bottom-4 left-4 sm:left-6 z-[110] px-4 py-3 rounded-xl shadow-lg text-sm font-medium text-white max-w-[calc(100vw-2rem)]"
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-[#202124] dark:bg-[#303134]'"
        x-text="toast.message"
    ></div>

</body>
</html>
