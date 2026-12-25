<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — SAHAJA Mail</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="h-[100dvh] flex flex-col overflow-hidden overflow-x-hidden bg-[#f6f8fc] dark:bg-[#1f1f1f] text-[#1f1f1f] dark:text-[#e3e3e3] font-sans antialiased">

    <!-- Topbar (Sticky h-16, Gmail-style) -->
    <header class="h-16 shrink-0 sticky top-0 z-30 bg-[#f6f8fc] dark:bg-[#1f1f1f] px-3 md:px-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <button
                type="button"
                id="adminSidebarOpen"
                class="md:hidden h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer shrink-0"
                aria-label="Buka menu"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="{{ route('admin.dashboard') }}" class="hidden md:flex items-center gap-2 w-60 shrink-0">
                <div class="h-12 flex items-center overflow-hidden">
                    <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-32 w-auto max-w-none object-contain -mx-3">
                </div>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd]">Admin</span>
            </a>

            <h1 class="text-base md:text-lg font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] truncate">@yield('title', 'Dashboard')</h1>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Sun / Moon Theme Icon Button -->
            <button
                type="button"
                id="adminDarkToggle"
                aria-label="Ganti tema"
                title="Ganti tema"
                class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] transition cursor-pointer"
            >
                <svg id="adminIconMoon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
                <svg id="adminIconSun" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </button>

            <!-- Admin Identity Chip -->
            <div class="h-10 px-2.5 sm:px-3.5 rounded-full bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] flex items-center gap-2 max-w-[200px] sm:max-w-[260px]">
                <span class="h-6 w-6 rounded-full bg-[#0b57d0] text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()?->name ?: auth()->user()?->email ?: 'A', 0, 1)) }}
                </span>
                <span class="hidden sm:inline text-xs font-medium truncate text-[#444746] dark:text-[#e3e3e3]">{{ auth()->user()?->email }}</span>
            </div>
        </div>
    </header>

    <!-- Shell Body -->
    <div class="flex-1 min-h-0 flex relative overflow-hidden">

        <!-- Mobile Backdrop -->
        <div id="adminSidebarBackdrop" class="hidden fixed inset-0 z-40 bg-black/50 md:hidden"></div>

        <!-- Sidebar (Desktop w-64, Mobile Drawer) -->
        <aside
            id="adminSidebar"
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] md:static md:z-auto md:w-64 md:max-w-none shrink-0 bg-[#f6f8fc] dark:bg-[#1f1f1f] shadow-2xl md:shadow-none flex flex-col transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-out"
        >
            <!-- Mobile Drawer Header -->
            <div class="md:hidden h-16 px-4 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <div class="h-12 flex items-center overflow-hidden">
                        <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-32 w-auto max-w-none object-contain -mx-3">
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd]">Admin</span>
                </div>
                <button type="button" id="adminSidebarClose" class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#e2e7eb] dark:hover:bg-[#2d2e30] cursor-pointer" aria-label="Tutup menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="px-3 pt-2 space-y-1 flex-1 overflow-y-auto gmail-scroll">
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="flex items-center gap-3.5 h-10 px-4 rounded-full text-sm transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-semibold' : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]' }}"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('admin.mailboxes.index') }}"
                    class="flex items-center gap-3.5 h-10 px-4 rounded-full text-sm transition {{ request()->routeIs('admin.mailboxes.*') ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-semibold' : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]' }}"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    <span>Mailboxes</span>
                </a>

                <a
                    href="{{ route('admin.lookup-logs.index') }}"
                    class="flex items-center gap-3.5 h-10 px-4 rounded-full text-sm transition {{ request()->routeIs('admin.lookup-logs.*') ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-semibold' : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]' }}"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                    </svg>
                    <span>Lookup Logs</span>
                </a>

                <a
                    href="{{ route('admin.compose') }}"
                    class="flex items-center gap-3.5 h-10 px-4 rounded-full text-sm transition {{ request()->routeIs('admin.compose') ? 'bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] font-semibold' : 'text-[#444746] dark:text-[#c4c7c5] font-medium hover:bg-[#eaebef] dark:hover:bg-[#2d2e30]' }}"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    <span>Compose Message</span>
                </a>

                <div class="pt-3 mt-3 border-t border-[#e8eaed] dark:border-[#2d2e30]">
                    <a
                        href="{{ route('home') }}"
                        class="flex items-center gap-3.5 h-10 px-4 rounded-full text-sm font-medium text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#eaebef] dark:hover:bg-[#2d2e30] transition"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        <span>Public App</span>
                    </a>
                </div>
            </nav>

            <div class="p-3 border-t border-[#e8eaed] dark:border-[#2d2e30] shrink-0">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center gap-3.5 h-10 px-4 rounded-full text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition cursor-pointer"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Rounded Content Surface -->
        <main class="flex-1 min-w-0 bg-white dark:bg-[#1e1f20] md:rounded-tl-2xl md:shadow-sm overflow-y-auto gmail-scroll p-4 sm:p-6">
            <div class="max-w-6xl mx-auto">
                @if (session('status'))
                    <div class="mb-5 px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 px-4 py-3 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-200 text-sm">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <!-- Admin Custom Confirm Modal (Zero browser confirm/alert) -->
    <div id="adminConfirmModal" class="hidden fixed inset-0 z-[100] items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div class="max-w-md w-full rounded-2xl bg-white dark:bg-[#2d2e30] border border-[#e0e3e7] dark:border-[#3c4043] p-6 shadow-2xl">
            <h3 id="adminConfirmTitle" class="text-base font-semibold text-[#1f1f1f] dark:text-[#e3e3e3]">Konfirmasi</h3>
            <p id="adminConfirmMessage" class="mt-2 text-sm text-[#5f6368] dark:text-[#c4c7c5]"></p>
            <div class="mt-6 flex items-center justify-end gap-2">
                <button type="button" id="adminConfirmCancel" class="px-4 py-2 rounded-full text-sm font-medium text-[#444746] dark:text-[#e3e3e3] bg-[#f1f3f4] dark:bg-[#3c4043] hover:bg-[#e2e7eb] dark:hover:bg-[#4a4d51] transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="adminConfirmOk" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-red-600 hover:bg-red-700 transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</body>
</html>
