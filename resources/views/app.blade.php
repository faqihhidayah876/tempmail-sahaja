<!DOCTYPE html>
<html lang="id" class="h-full" x-data="{ ...mailApp(), showMobileSearch: false }" x-init="init()" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SAHAJA Mail — Temporary Email</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-[100dvh] flex flex-col overflow-hidden overflow-x-hidden bg-[#f6f8fc] dark:bg-[#1f1f1f] text-[#1f1f1f] dark:text-[#e3e3e3] font-sans antialiased">

    <!-- Topbar (Gmail 64px Header) -->
    <header class="h-16 shrink-0 sticky top-0 z-30 bg-[#f6f8fc] dark:bg-[#1f1f1f] px-2 md:px-4 flex items-center gap-2 md:gap-4">
        <!-- Left: Hamburger + Logo -->
        <div class="flex items-center gap-1 md:gap-2 shrink-0 md:w-60">
            <button
                type="button"
                @click="showMobileSidebar = !showMobileSidebar"
                class="md:hidden h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer shrink-0"
                aria-label="Toggle menu"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="/" class="h-12 flex items-center overflow-hidden shrink-0" aria-label="SAHAJA Mail">
                <img
                    src="https://cdn.dbimg.app/4Ovs1cD1.png"
                    alt="logo-samping-tempmail-sahaja.png"
                    class="h-32 sm:h-40 w-auto max-w-none object-contain -mx-3 sm:-mx-4"
                >
            </a>
        </div>

        <!-- Center: Gmail Pill Search Bar (Desktop >= md) -->
        <div class="hidden md:flex flex-1 justify-start px-1 min-w-0">
            <div class="w-full max-w-[720px] h-12 rounded-full bg-[#eaf1fb] dark:bg-[#2d2e30] hover:bg-[#dde3ea] dark:hover:bg-[#35373a] focus-within:bg-white dark:focus-within:bg-[#303134] focus-within:shadow-md flex items-center px-4 gap-3 transition">
                <svg class="w-5 h-5 text-[#444746] dark:text-[#9aa0a6] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    @input.debounce.300ms="loadInbox()"
                    @keydown.enter="loadInbox()"
                    placeholder="Telusuri email"
                    class="bg-transparent border-0 outline-none flex-1 min-w-0 text-[15px] text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#5f6368] dark:placeholder:text-[#9aa0a6]"
                >
                <button
                    type="button"
                    x-show="searchQuery.length > 0"
                    x-cloak
                    @click="searchQuery = ''; loadInbox()"
                    title="Bersihkan pencarian"
                    class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 transition cursor-pointer shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile spacer -->
        <div class="flex-1 md:hidden"></div>

        <!-- Right Actions -->
        <div class="flex items-center gap-1 md:gap-1.5 shrink-0">
            <!-- Mobile search toggle -->
            <button
                type="button"
                x-show="activeToken"
                x-cloak
                @click="showMobileSearch = !showMobileSearch"
                title="Cari email"
                class="md:hidden h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                </svg>
            </button>

            <!-- Refresh -->
            <button
                type="button"
                x-show="activeToken"
                x-cloak
                @click="refreshAll()"
                title="Muat ulang"
                class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer"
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

            <!-- Mailbox Switcher Pill -->
            <div class="relative" @click.outside="showSwitcher = false">
                <button
                    type="button"
                    @click="showSwitcher = !showSwitcher"
                    class="h-10 md:h-11 px-2.5 md:px-3.5 rounded-full bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] hover:shadow-md flex items-center gap-2 max-w-[165px] sm:max-w-[230px] md:max-w-[280px] transition cursor-pointer"
                >
                    <span
                        class="h-6 w-6 rounded-full bg-[#1a73e8] text-white text-[11px] font-semibold flex items-center justify-center shrink-0"
                        x-text="activeToken ? initials(mailboxInfo?.address || activeMailbox()?.address || 'M') : 'M'"
                    ></span>
                    <span class="truncate text-xs sm:text-sm md:text-[14px] font-medium text-[#1f1f1f] dark:text-[#e3e3e3]" x-text="mailboxInfo?.address || activeMailbox()?.address || 'Pilih Mailbox'"></span>
                    <span
                        x-show="(mailboxInfo?.counts?.unread || 0) > 0"
                        x-cloak
                        x-text="mailboxInfo?.counts?.unread"
                        class="px-1.5 py-0.5 text-[11px] font-semibold rounded-full bg-[#0b57d0] text-white shrink-0"
                    ></span>
                    <svg class="w-4 h-4 shrink-0 text-[#5f6368] dark:text-[#9aa0a6]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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
                        <button
                            type="button"
                            x-show="mailboxInfo?.address"
                            @click="copyAddress()"
                            class="text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:underline cursor-pointer"
                        >
                            Salin Aktif
                        </button>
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
                                    <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">
                                        <span x-text="formatExpiry(m.expires_at)" :class="isMailboxExpired(m) && 'text-red-500 font-medium'"></span>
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

                    <div class="pt-2 border-t border-[#f1f3f4] dark:border-[#3c4043]">
                        <button
                            type="button"
                            @click="showSwitcher = false; showGenerateModal = true"
                            class="w-full py-2 px-3 rounded-full bg-[#c2e7ff] dark:bg-[#004a77] hover:bg-[#a8d8ff] dark:hover:bg-[#0b57d0] text-[#001d35] dark:text-[#d3e3fd] text-xs font-semibold transition cursor-pointer"
                        >
                            + Buat Mailbox Baru
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Collapsible Search Bar -->
    <div
        x-show="showMobileSearch && activeToken"
        x-cloak
        x-transition
        class="md:hidden px-3 pb-2.5 bg-[#f6f8fc] dark:bg-[#1f1f1f] shrink-0"
    >
        <div class="w-full h-11 rounded-full bg-[#eaf1fb] dark:bg-[#2d2e30] focus-within:bg-white dark:focus-within:bg-[#303134] focus-within:shadow flex items-center px-3.5 gap-2.5 transition">
            <svg class="w-4 h-4 text-[#444746] dark:text-[#9aa0a6] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
            </svg>
            <input
                type="text"
                x-model="searchQuery"
                @input.debounce.300ms="loadInbox()"
                @keydown.enter="loadInbox()"
                placeholder="Cari email atau pengirim..."
                class="bg-transparent border-0 outline-none flex-1 min-w-0 text-sm text-[#1f1f1f] dark:text-[#e3e3e3] placeholder:text-[#5f6368] dark:placeholder:text-[#9aa0a6]"
            >
            <button
                type="button"
                x-show="searchQuery.length > 0"
                @click="searchQuery = ''; loadInbox()"
                class="p-1 text-[#5f6368] dark:text-[#9aa0a6]"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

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

        <!-- Sidebar (Desktop static w-64 #f6f8fc, Mobile slide-over drawer) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] md:static md:z-auto md:w-64 md:max-w-none shrink-0 bg-[#f6f8fc] dark:bg-[#1f1f1f] shadow-2xl md:shadow-none flex flex-col transform transition-transform duration-200 ease-out md:translate-x-0"
            :class="showMobileSidebar ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
        >
            <!-- Mobile Drawer Header -->
            <div class="md:hidden h-16 px-4 flex items-center justify-between shrink-0">
                <div class="h-12 flex items-center overflow-hidden">
                    <img
                        src="https://cdn.dbimg.app/4Ovs1cD1.png"
                        alt="logo-samping-tempmail-sahaja.png"
                        class="h-32 w-auto max-w-none object-contain -mx-3"
                    >
                </div>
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

            <!-- Gmail Compose-style "Mailbox Baru" Button -->
            <div class="px-3 pt-2 pb-4 shrink-0">
                <button
                    type="button"
                    @click="showGenerateModal = true; showMobileSidebar = false"
                    class="inline-flex items-center gap-3 h-14 px-5 rounded-2xl bg-[#c2e7ff] dark:bg-[#004a77] text-[#001d35] dark:text-[#d3e3fd] font-semibold text-[15px] shadow-sm hover:shadow-md hover:bg-[#a8d8ff] dark:hover:bg-[#0b57d0] dark:hover:text-white transition w-fit min-w-[162px] cursor-pointer"
                >
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Mailbox Baru</span>
                </button>
            </div>

            <!-- Folder Navigation Pills -->
            <nav class="px-3 space-y-0.5 shrink-0">
                <button
                    type="button"
                    @click="setFolder('inbox')"
                    class="w-full flex items-center gap-4 h-10 px-4 rounded-full text-[14px] transition cursor-pointer select-none"
                    :class="currentFolder === 'inbox'
                        ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                        : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]'"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    <span class="truncate">Kotak Masuk</span>
                    <span
                        x-show="(mailboxInfo?.counts?.unread || 0) > 0"
                        x-cloak
                        x-text="mailboxInfo?.counts?.unread"
                        class="ml-auto text-xs font-bold"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('starred')"
                    class="w-full flex items-center gap-4 h-10 px-4 rounded-full text-[14px] transition cursor-pointer select-none"
                    :class="currentFolder === 'starred'
                        ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                        : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]'"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <span class="truncate">Berbintang</span>
                    <span
                        x-show="(mailboxInfo?.counts?.starred || 0) > 0"
                        x-cloak
                        x-text="mailboxInfo?.counts?.starred"
                        class="ml-auto text-xs font-semibold"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="setFolder('trash')"
                    class="w-full flex items-center gap-4 h-10 px-4 rounded-full text-[14px] transition cursor-pointer select-none"
                    :class="currentFolder === 'trash'
                        ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-bold'
                        : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]'"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span class="truncate">Sampah</span>
                    <span
                        x-show="(mailboxInfo?.counts?.trash || 0) > 0"
                        x-cloak
                        x-text="mailboxInfo?.counts?.trash"
                        class="ml-auto text-xs font-semibold"
                    ></span>
                </button>
            </nav>

            <!-- Section: MY MAILBOXES (Gmail Labels style) -->
            <div class="mt-5 px-3 flex-1 min-h-0 overflow-y-auto gmail-scroll">
                <div class="flex items-center justify-between px-4 mb-1.5">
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

                <div class="space-y-0.5">
                    <template x-for="m in mailboxes" :key="m.token">
                        <div
                            @click="switchMailbox(m.token)"
                            class="group flex items-center gap-2 h-9 px-4 rounded-full text-[13px] cursor-pointer transition min-w-0"
                            :class="m.token === activeToken
                                ? 'bg-[#d3e3fd]/70 dark:bg-[#0842a0]/60 text-[#001d35] dark:text-[#d3e3fd] font-semibold'
                                : 'text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]'"
                        >
                            <span class="truncate flex-1 min-w-0" x-text="m.address"></span>
                            <span
                                x-show="(m.unread || 0) > 0"
                                x-text="m.unread"
                                class="text-[11px] font-semibold shrink-0"
                            ></span>
                            <button
                                type="button"
                                @click.stop="removeMailbox(m.token)"
                                title="Hapus dari daftar"
                                class="opacity-100 md:opacity-0 md:group-hover:opacity-100 p-1 rounded-full hover:bg-black/10 dark:hover:bg-white/10 hover:text-red-600 dark:hover:text-red-400 shrink-0 transition cursor-pointer"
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
            <div class="mt-auto pt-3 pb-3 px-5 border-t border-[#e8eaed] dark:border-[#2d2e30] text-[11px] text-[#5f6368] dark:text-[#9aa0a6] flex items-center justify-between shrink-0">
                <span>Receive-only</span>
                <span>Auto-refresh 30s</span>
            </div>
        </aside>

        <!-- Main Content Card (Gmail Rounded Top-Left Surface) -->
        <main class="flex-1 min-w-0 bg-white dark:bg-[#1e1f20] md:rounded-tl-2xl md:shadow-sm overflow-hidden flex overflow-x-hidden">

            <!-- Onboarding Card (when no mailbox exists) -->
            <template x-if="!activeToken">
                <div class="flex-1 flex items-center justify-center p-4 sm:p-6 overflow-y-auto gmail-scroll">
                    <div class="max-w-md w-full mx-auto rounded-2xl border border-[#e0e3e7] dark:border-[#3c4043] bg-white dark:bg-[#1e1f20] shadow-lg p-7 sm:p-8 text-center">
                        <div class="h-24 flex items-center justify-center overflow-hidden mb-3">
                            <img
                                src="https://cdn.dbimg.app/4Ovs1cD1.png"
                                alt="logo-samping-tempmail-sahaja.png"
                                class="h-52 sm:h-60 w-auto max-w-none object-contain"
                            >
                        </div>
                        <h1 class="text-xl font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] mb-2">Selamat datang di SAHAJA Mail</h1>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6] mb-6 leading-relaxed">
                            Buat alamat email sementara instan tanpa registrasi. Pilih masa aktif mailbox pertama Anda di bawah ini.
                        </p>

                        <div class="text-left mb-5">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">
                                Masa Aktif Mailbox
                            </label>
                            <select
                                x-model="selectedLifespan"
                                class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-3.5 text-sm text-[#1f1f1f] dark:text-[#e3e3e3] focus:border-[#0b57d0] focus:bg-white dark:focus:bg-[#303134] focus:outline-none transition"
                            >
                                <option value="1h">1 jam</option>
                                <option value="1d">1 hari</option>
                                <option value="7d">7 hari</option>
                                <option value="30d">30 hari</option>
                                <option value="forever">Selamanya</option>
                            </select>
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
                    </div>
                </div>
            </template>

            <!-- Active Mailbox Workspace -->
            <template x-if="activeToken">
                <div class="flex-1 min-w-0 flex overflow-hidden">

                    <!-- Mail List Column (Gmail Dense List) -->
                    <section
                        class="w-full md:w-[42%] md:min-w-[340px] md:max-w-[480px] shrink-0 md:border-r border-[#f1f3f4] dark:border-[#2d2e30] bg-white dark:bg-[#1e1f20] flex-col min-w-0 min-h-0 overflow-hidden"
                        :class="selectedEmail ? 'hidden md:flex' : 'flex'"
                    >
                        <!-- Compact Active Mailbox Info Bar -->
                        <div class="px-4 py-2 bg-[#f6f8fc]/70 dark:bg-[#262729] border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between gap-2 shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="mailboxInfo?.address || activeMailbox()?.address"></div>
                                <div class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6]" x-text="formatExpiry(mailboxInfo?.expires_at)"></div>
                            </div>
                            <button
                                type="button"
                                @click="copyAddress()"
                                class="px-3 py-1 rounded-full text-xs font-medium bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] text-[#1f1f1f] dark:text-[#e3e3e3] hover:bg-[#eaf1fb] dark:hover:bg-[#3c4043] shrink-0 transition cursor-pointer"
                            >
                                Salin
                            </button>
                        </div>

                        <!-- Gmail List Toolbar -->
                        <div class="h-12 px-3 flex items-center justify-between border-b border-[#f1f3f4] dark:border-[#2d2e30] shrink-0">
                            <div class="flex items-center gap-2 min-w-0 px-1">
                                <h2 class="text-sm font-medium text-[#1f1f1f] dark:text-[#e3e3e3] truncate" x-text="folderTitle()"></h2>
                                <span class="text-xs text-[#5f6368] dark:text-[#9aa0a6] shrink-0" x-text="emails.length"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    x-show="currentFolder === 'trash' && emails.length > 0"
                                    x-cloak
                                    @click="emptyTrash()"
                                    class="text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 px-2.5 py-1 rounded-full transition cursor-pointer"
                                >
                                    Kosongkan sampah
                                </button>
                                <button
                                    type="button"
                                    @click="refreshAll()"
                                    title="Muat ulang daftar"
                                    class="h-9 w-9 rounded-full flex items-center justify-center text-[#444746] dark:text-[#9aa0a6] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" :class="loading && 'animate-spin'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Email Rows -->
                        <div class="flex-1 min-h-0 overflow-y-auto gmail-scroll">
                            <template x-if="emails.length === 0 && !loading">
                                <div class="py-16 px-6 text-center text-[#5f6368] dark:text-[#9aa0a6]">
                                    <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="text-sm" x-text="searchQuery ? 'Tidak ada email yang cocok.' : 'Belum ada email di folder ini.'"></p>
                                </div>
                            </template>

                            <template x-for="email in emails" :key="email.id">
                                <div
                                    @click="openEmail(email.id)"
                                    class="group flex items-center gap-2 h-11 px-2.5 border-b border-[#f1f3f4] dark:border-[#2d2e30] cursor-pointer hover:bg-[#f2f6fc] dark:hover:bg-[#2d2e30] transition min-w-0"
                                    :class="[
                                        selectedEmail?.id === email.id
                                            ? 'bg-[#d3e3fd]/50 dark:bg-[#0842a0]/40'
                                            : (!email.is_read ? 'bg-white dark:bg-[#1e1f20]' : 'bg-[#f9fbfd]/60 dark:bg-transparent')
                                    ]"
                                >
                                    <!-- Star -->
                                    <button
                                        type="button"
                                        @click.stop="toggleStar(email.id)"
                                        class="h-8 w-8 rounded-full flex items-center justify-center hover:bg-black/5 dark:hover:bg-white/10 shrink-0 transition cursor-pointer"
                                        :class="email.is_starred ? 'text-[#f4b400] dark:text-[#fdd663]' : 'text-[#b0b5ba] dark:text-[#5f6368] hover:text-[#f4b400]'"
                                        aria-label="Bintangi"
                                    >
                                        <svg class="w-[18px] h-[18px]" :fill="email.is_starred ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                        </svg>
                                    </button>

                                    <!-- Small Initials Avatar -->
                                    <div
                                        class="h-7 w-7 rounded-full shrink-0 flex items-center justify-center text-[11px] font-semibold"
                                        :class="email.is_admin_message
                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200'
                                            : 'bg-[#1a73e8]/15 text-[#1a73e8] dark:bg-[#a8c7fa]/20 dark:text-[#a8c7fa]'"
                                        x-text="initials(email.sender_name, email.sender_email)"
                                    ></div>

                                    <!-- Sender -->
                                    <span
                                        class="w-[100px] sm:w-[125px] shrink-0 truncate text-[13.5px]"
                                        :class="!email.is_read ? 'font-bold text-[#1f1f1f] dark:text-[#e3e3e3]' : 'font-normal text-[#5f6368] dark:text-[#c4c7c5]'"
                                        x-text="email.sender_name"
                                    ></span>

                                    <!-- Subject + Inline Preview -->
                                    <div class="flex-1 min-w-0 flex items-baseline gap-1.5 overflow-hidden">
                                        <span
                                            class="truncate text-[13.5px] text-[#1f1f1f] dark:text-[#e3e3e3]"
                                            :class="!email.is_read ? 'font-bold' : 'font-normal'"
                                            x-text="email.subject"
                                        ></span>
                                        <span
                                            x-show="email.preview"
                                            class="hidden sm:inline truncate text-[13px] text-[#5f6368] dark:text-[#9aa0a6] font-normal"
                                            x-text="'— ' + email.preview"
                                        ></span>
                                    </div>

                                    <!-- Admin Badge -->
                                    <span
                                        x-show="email.is_admin_message"
                                        class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 shrink-0"
                                    >
                                        Admin
                                    </span>

                                    <!-- Time -->
                                    <span
                                        class="shrink-0 text-[12px] w-[54px] text-right"
                                        :class="!email.is_read ? 'font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]' : 'text-[#5f6368] dark:text-[#9aa0a6]'"
                                        x-text="formatTime(email.received_at)"
                                    ></span>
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
                                <div class="h-12 px-3 md:px-5 border-b border-[#f1f3f4] dark:border-[#2d2e30] flex items-center justify-between gap-2 shrink-0">
                                    <div class="flex items-center gap-1">
                                        <!-- Mobile Back Button -->
                                        <button
                                            type="button"
                                            @click="selectedEmail = null"
                                            class="md:hidden h-9 w-9 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] cursor-pointer"
                                            aria-label="Kembali ke daftar"
                                        >
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                            </svg>
                                        </button>

                                        <!-- Star -->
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

                                        <!-- Delete / Restore / Force Delete -->
                                        <template x-if="!selectedEmail.is_deleted">
                                            <button
                                                type="button"
                                                @click="softDelete(selectedEmail.id)"
                                                title="Pindah ke Sampah"
                                                class="h-9 px-3 rounded-full flex items-center gap-1.5 text-xs font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#2d2e30] hover:text-red-600 dark:hover:text-red-400 transition cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </template>

                                        <template x-if="selectedEmail.is_deleted">
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    @click="restore(selectedEmail.id)"
                                                    class="h-8 px-3 rounded-full text-xs font-medium text-[#0b57d0] dark:text-[#a8c7fa] hover:bg-[#eaf1fb] dark:hover:bg-[#0842a0]/40 transition cursor-pointer"
                                                >
                                                    Pulihkan
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="forceDelete(selectedEmail.id)"
                                                    class="h-8 px-3 rounded-full text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition cursor-pointer"
                                                >
                                                    Hapus Permanen
                                                </button>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6] shrink-0 hidden sm:block" x-text="formatFullDate(selectedEmail.received_at)"></div>
                                </div>

                                <!-- Email Subject & Sender Header -->
                                <div class="px-5 md:px-6 pt-5 pb-3 shrink-0">
                                    <div class="flex items-center gap-2.5 flex-wrap mb-4">
                                        <h2 class="text-[20px] md:text-[22px] font-normal text-[#1f1f1f] dark:text-[#e3e3e3] leading-snug break-words" x-text="selectedEmail.subject"></h2>
                                        <span
                                            x-show="selectedEmail.is_admin_message"
                                            class="px-2 py-0.5 text-[11px] font-semibold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 shrink-0"
                                        >
                                            Admin
                                        </span>
                                    </div>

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
                                                <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6] sm:hidden mt-0.5" x-text="formatFullDate(selectedEmail.received_at)"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sandboxed Iframe Body (Strict XSS Protection: empty sandbox="") -->
                                <div class="flex-1 min-h-0 px-4 pb-4 md:px-6">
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

    <!-- Generate Mailbox Modal -->
    <div
        x-show="showGenerateModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="showGenerateModal = false"
        @keydown.escape.window="showGenerateModal = false"
    >
        <div
            class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] shadow-2xl p-6"
        >
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]">Buat Mailbox Baru</h3>
                <button
                    type="button"
                    @click="showGenerateModal = false"
                    class="h-8 w-8 rounded-full flex items-center justify-center text-[#5f6368] dark:text-[#9aa0a6] hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="mb-5">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">
                    Masa Aktif
                </label>
                <select
                    x-model="selectedLifespan"
                    class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3.5 text-sm text-[#1f1f1f] dark:text-[#e3e3e3] focus:border-[#0b57d0] focus:outline-none"
                >
                    <option value="1h">1 jam</option>
                    <option value="1d">1 hari</option>
                    <option value="7d">7 hari</option>
                    <option value="30d">30 hari</option>
                    <option value="forever">Selamanya</option>
                </select>
                <p class="mt-2 text-xs text-[#5f6368] dark:text-[#9aa0a6]">
                    Alamat acak akan dibuat di domain <span class="font-medium text-[#1f1f1f] dark:text-[#e3e3e3]">{{ config('tempmail.domain') }}</span>.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    @click="showGenerateModal = false"
                    class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#c4c7c5] hover:bg-[#eaebef] dark:hover:bg-[#3c4043] transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="generateMailbox(selectedLifespan)"
                    :disabled="generating"
                    class="px-5 py-2 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] disabled:opacity-60 text-white text-sm font-semibold transition cursor-pointer"
                >
                    <span x-show="!generating">Generate</span>
                    <span x-show="generating" x-cloak>Membuat...</span>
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
        <div
            class="max-w-md w-full rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] p-6 shadow-2xl"
            role="dialog"
            aria-modal="true"
        >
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
                <button
                    type="button"
                    @click="closeConfirm()"
                    class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#e3e3e3] bg-[#f1f3f4] dark:bg-[#3c4043] hover:bg-[#e2e7eb] dark:hover:bg-[#4a4d51] transition cursor-pointer"
                    x-text="confirmModal.cancelText"
                ></button>
                <button
                    type="button"
                    @click="runConfirm()"
                    class="px-5 py-2 rounded-full text-sm font-semibold text-white transition cursor-pointer"
                    :class="confirmModal.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-[#0b57d0] hover:bg-[#0842a0]'"
                    x-text="confirmModal.confirmText"
                ></button>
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
