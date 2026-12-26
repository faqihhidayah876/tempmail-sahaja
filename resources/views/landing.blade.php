<!DOCTYPE html>
<html lang="id" class="h-full overflow-x-hidden" x-data="landingApp()" x-init="init()" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b57d0">
    <meta name="description" content="SAHAJA Mail — Layanan email sementara bergaya Gmail dengan auto-extract OTP, Mailbox Permanen SAHAJA ID, Cloud Sahaja, Share QR, dan proteksi Cloudflare Edge.">
    <title>SAHAJA Mail — Email Sementara, Pengalaman Kelas Enterprise</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
</head>
<body class="min-h-full bg-white dark:bg-[#0b0f19] text-[#1f1f1f] dark:text-[#e3e3e3] font-sans antialiased overflow-x-hidden">

    <!-- Sticky Glass Navbar -->
    <header class="sticky top-0 z-40 h-16 bg-white/80 dark:bg-[#0b0f19]/80 backdrop-blur-md border-b border-[#e8eaed] dark:border-[#2d2e30]">
        <div class="max-w-7xl mx-auto h-full px-4 sm:px-6 flex items-center justify-between gap-4">
            <!-- Brand -->
            <a href="/" class="flex items-center gap-2 shrink-0">
                <div class="h-12 flex items-center overflow-hidden">
                    <img
                        src="https://cdn.dbimg.app/4Ovs1cD1.png"
                        alt="logo-samping-tempmail-sahaja.png"
                        class="h-32 sm:h-36 w-auto max-w-none object-contain -mx-3"
                    >
                </div>
            </a>

            <!-- Center Anchor Links (Desktop) -->
            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-[#5f6368] dark:text-[#9aa0a6]">
                <a href="#fitur" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition">Fitur</a>
                <a href="#cara-kerja" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition">Cara Kerja</a>
                <a href="#keamanan" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition">Keamanan</a>
                <a href="#ekosistem" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition">Ekosistem</a>
                <a href="#faq" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition">FAQ</a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="toggleDark()"
                    aria-label="Ganti tema"
                    title="Ganti tema"
                    class="h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#1e293b] transition cursor-pointer"
                >
                    <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>

                @auth
                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-2 px-4 h-10 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-xs sm:text-sm font-semibold shadow-sm transition max-w-[240px]">
                        <span class="truncate">Buka Aplikasi ({{ Auth::user()->username ? Auth::user()->username.'@sahaja-ai.my.id' : Auth::user()->email }})</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                        @csrf
                        <button type="submit" class="px-3 h-10 rounded-full text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#f1f3f4] dark:hover:bg-[#1e293b] transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center px-3.5 h-10 rounded-full text-sm font-medium text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#f1f3f4] dark:hover:bg-[#1e293b] transition">
                        Coba Gratis
                    </a>
                    <a href="{{ route('auth.sahaja-id.redirect') }}" class="hidden sm:inline-flex items-center justify-center gap-2 px-4 h-10 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-semibold shadow-sm hover:shadow transition">
                        <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-5 w-5 object-contain rounded-full bg-white p-0.5">
                        <span>Masuk dengan SAHAJA ID</span>
                    </a>
                @endauth

                <!-- Mobile Hamburger -->
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    aria-label="Menu navigasi"
                    class="md:hidden h-10 w-10 rounded-full flex items-center justify-center text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f1f3f4] dark:hover:bg-[#1e293b] cursor-pointer"
                >
                    <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Drawer -->
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition
            @click.outside="mobileMenuOpen = false"
            class="md:hidden bg-white dark:bg-[#111827] border-b border-[#e8eaed] dark:border-[#2d2e30] px-4 py-4 space-y-2 shadow-xl"
        >
            <a href="#fitur" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">Fitur</a>
            <a href="#cara-kerja" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">Cara Kerja</a>
            <a href="#keamanan" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">Keamanan</a>
            <a href="#ekosistem" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">Ekosistem</a>
            <a href="#faq" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">FAQ</a>
            <a href="{{ route('admin.login') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#5f6368] dark:text-[#9aa0a6] hover:bg-[#f6f8fc] dark:hover:bg-[#1e293b]">Admin Panel</a>
            <div class="pt-2 space-y-2">
                @auth
                    <a href="{{ route('home') }}" class="flex items-center justify-center w-full h-11 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-semibold">
                        Buka Aplikasi ({{ Auth::user()->username ?: Auth::user()->name }})
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full h-10 rounded-full border border-[#d0d7de] dark:border-[#3c4043] text-sm font-medium">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('auth.sahaja-id.redirect') }}" class="flex items-center justify-center gap-2 w-full h-11 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-semibold">
                        <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-5 w-5 object-contain rounded-full bg-white p-0.5">
                        <span>Masuk dengan SAHAJA ID</span>
                    </a>
                    <a href="{{ route('home') }}" class="flex items-center justify-center w-full h-10 rounded-full border border-[#d0d7de] dark:border-[#3c4043] text-sm font-semibold">
                        Coba Gratis Tanpa Login
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section class="relative landing-mesh pt-10 pb-16 lg:pt-20 lg:pb-28 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-14 items-center">
            <!-- Left Copy -->
            <div class="space-y-5 sm:space-y-6 min-w-0 w-full">

                <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-bold tracking-tight leading-[1.12] text-[#1f1f1f] dark:text-white break-words">
                    Email Sementara, Pengalaman <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#0b57d0] to-[#38bdf8]">Kelas Enterprise.</span>
                </h1>

                <p class="text-sm sm:text-lg text-[#5f6368] dark:text-[#9aa0a6] leading-relaxed max-w-xl break-words">
                    Buat alamat <strong class="text-[#1f1f1f] dark:text-white">&#64;{{ config('tempmail.domain') }}</strong> instan tanpa registrasi. Nikmati antarmuka mirip Gmail, deteksi OTP 1-klik, Mailbox Permanen SAHAJA ID, integrasi Cloud Sahaja, dan keamanan sandbox di edge Cloudflare.
                </p>

                <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 pt-1">
                    @auth
                        <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm sm:text-base font-semibold shadow-lg shadow-blue-600/20 hover:-translate-y-0.5 transition max-w-full">
                            <span class="truncate">Buka Aplikasi ({{ Auth::user()->username ? Auth::user()->username.'@sahaja-ai.my.id' : Auth::user()->email }})</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </a>
                    @else
                        <a href="{{ route('auth.sahaja-id.redirect') }}" class="inline-flex items-center justify-center gap-2.5 px-6 h-12 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm sm:text-base font-semibold shadow-lg shadow-blue-600/20 hover:-translate-y-0.5 transition">
                            <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-6 w-6 object-contain rounded-full bg-white p-0.5 shrink-0">
                            <span>Masuk dengan SAHAJA ID</span>
                        </a>
                        <a href="{{ route('home') }}" class="inline-flex items-center justify-center px-6 h-12 rounded-full border border-[#d0d7de] dark:border-[#3c4043] bg-white/80 dark:bg-[#181c25] hover:bg-[#f6f8fc] dark:hover:bg-[#2d2e30] text-sm font-semibold transition">
                            Coba Gratis Tanpa Login
                        </a>
                    @endauth
                </div>
                <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] leading-relaxed">
                    Sinkronkan mailbox lintas perangkat &amp; buka masa aktif 7 hari hingga selamanya dengan <strong>SAHAJA ID</strong>.
                </p>

                <!-- Trust Mini Row -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4 border-t border-[#e8eaed] dark:border-[#2d2e30] text-xs font-medium text-[#5f6368] dark:text-[#9aa0a6]">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-[#0b57d0] dark:text-[#60a5fa] shrink-0">✓</span> <span class="truncate">0 Registrasi</span>
                    </div>
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-[#0b57d0] dark:text-[#60a5fa] shrink-0">✓</span> <span class="truncate">Auto-Extract OTP</span>
                    </div>
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-[#0b57d0] dark:text-[#60a5fa] shrink-0">✓</span> <span class="truncate">SAHAJA ID Sync</span>
                    </div>
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-[#0b57d0] dark:text-[#60a5fa] shrink-0">✓</span> <span class="truncate">Cloudflare Edge</span>
                    </div>
                </div>
            </div>

            <!-- Right Visual: Photo Backdrop + Live Gmail-like Product Mockup -->
            <div class="relative min-w-0 w-full">
                <div class="relative rounded-2xl sm:rounded-3xl overflow-hidden shadow-2xl border border-[#e0e3e7] dark:border-[#2d2e30] bg-gradient-to-br from-[#0b57d0] via-[#1e3a8a] to-[#0f172a] p-3 sm:p-6">
                    <!-- High-res Unsplash Tech/Privacy Backdrop -->
                    <img
                        src="https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=1200&q=80"
                        alt="Workspace privasi dan keamanan digital SAHAJA Mail"
                        loading="eager"
                        referrerpolicy="no-referrer"
                        onerror="this.style.display='none'"
                        class="absolute inset-0 w-full h-full object-cover opacity-25 mix-blend-luminosity"
                    >

                    <!-- Browser Frame Mockup -->
                    <div class="relative rounded-xl sm:rounded-2xl bg-white dark:bg-[#1e1f20] shadow-2xl border border-white/20 overflow-hidden">
                        <!-- Fake Topbar -->
                        <div class="h-11 px-3 bg-[#f6f8fc] dark:bg-[#1f1f1f] border-b border-[#e8eaed] dark:border-[#2d2e30] flex items-center justify-between gap-2 min-w-0">
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                            </div>
                            <div class="hidden sm:flex flex-1 min-w-0 max-w-[220px] h-7 rounded-full bg-[#eaf1fb] dark:bg-[#2d2e30] px-3 items-center text-[11px] text-[#5f6368] dark:text-[#9aa0a6]">
                                <span class="truncate">tempmail.sahaja-ai.my.id/app</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 shrink-0">Auto-refresh 30s</span>
                        </div>

                        <!-- Fake Inbox List -->
                        <div class="divide-y divide-[#f1f3f4] dark:divide-[#2d2e30] text-left">
                            <div class="px-4 py-3 bg-[#f2f6fc]/70 dark:bg-[#2d2e30]/50 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#0b57d0]"></span>
                                        <span class="text-xs font-bold text-[#1f1f1f] dark:text-white truncate">Cloudflare Security</span>
                                        <span class="text-[10px] text-[#5f6368] dark:text-[#9aa0a6] ml-auto">baru saja</span>
                                    </div>
                                    <div class="text-xs font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] truncate mt-0.5">Kode Verifikasi Login Anda</div>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <button type="button" @click="demoCopyOtp()" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 cursor-pointer">
                                            <span>OTP: 652800</span>
                                            <span class="underline" x-text="copiedDemoOtp ? 'Disalin!' : 'Salin'"></span>
                                        </button>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] bg-[#eaf1fb] dark:bg-[#0842a0]/50 text-[#0b57d0] dark:text-[#a8c7fa] font-medium">OTP</span>
                                    </div>
                                </div>
                            </div>

                            <div class="px-4 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-[#1f1f1f] dark:text-[#e3e3e3] truncate">GitHub</span>
                                        <span class="text-[10px] text-[#5f6368] dark:text-[#9aa0a6] ml-auto">3m lalu</span>
                                    </div>
                                    <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6] truncate mt-0.5">[SAHAJA] New sign-in from Debian i386 server</div>
                                </div>
                            </div>

                            <div class="px-4 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium text-[#5f6368] dark:text-[#c4c7c5] truncate">SAHAJA Admin</span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">Admin</span>
                                        <span class="text-[10px] text-[#5f6368] dark:text-[#9aa0a6] ml-auto">12m lalu</span>
                                    </div>
                                    <div class="text-xs text-[#5f6368] dark:text-[#9aa0a6] truncate mt-0.5">Selamat datang di ekosistem SAHAJA Suite!</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Glass Card: Permanent Mailbox & Cloud Ready -->
                    <div class="relative mt-4 rounded-2xl bg-white/90 dark:bg-[#111827]/90 backdrop-blur-md border border-white/40 dark:border-[#334155] p-3.5 shadow-xl flex items-center gap-3">
                        <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-[#0b57d0] to-[#38bdf8] text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                        </div>
                        <div class="min-w-0 flex-1 text-left">
                            <div class="text-xs font-bold text-[#1f1f1f] dark:text-white">Mailbox Permanen &amp; Cloud Sahaja Siap</div>
                            <p class="text-[11px] text-[#5f6368] dark:text-[#9aa0a6] truncate">Sinkron lintas perangkat dengan SAHAJA ID &amp; arsipkan email 1-klik ke Cloud Sahaja.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FITUR UTAMA (Bento Grid 9 Cards) -->
    <section id="fitur" class="py-20 bg-[#f6f8fc] dark:bg-[#111827] border-y border-[#e8eaed] dark:border-[#1f2937]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="text-center max-w-2xl mx-auto mb-14 reveal">
                <span class="text-xs font-semibold uppercase tracking-widest text-[#0b57d0] dark:text-[#60a5fa]">Fitur Lengkap</span>
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight mt-2">Semua yang Anda Butuhkan dari Email Sementara Modern</h2>
                <p class="text-sm sm:text-base text-[#5f6368] dark:text-[#9aa0a6] mt-3">Dirancang ringan untuk kecepatan tinggi, dengan fitur produktivitas setara webmail profesional.</p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- 1 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-[#eaf1fb] dark:bg-[#0842a0]/40 text-[#0b57d0] dark:text-[#a8c7fa] flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">Multi-Mailbox & Switch Instan</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Buat banyak alamat sekaligus dengan masa aktif 1 jam hingga selamanya, lalu pindah akun dari header seperti Gmail.</p>
                </div>

                <!-- 2 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] overflow-hidden hover:-translate-y-1 hover:shadow-lg transition flex flex-col">
                    <div class="h-28 bg-gradient-to-r from-[#0b57d0] to-[#38bdf8] relative overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1200&q=80" alt="Antarmuka produktivitas mirip Gmail" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'" class="w-full h-full object-cover opacity-75">
                    </div>
                    <div class="p-6 flex-1">
                        <h3 class="text-base font-bold mb-1.5">Tampilan Gmail-Like</h3>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Sidebar collapsible ala rail Gmail, folder Kotak Masuk/Terkirim/Berbintang/Sampah, label OTP/Penting/Promo, serta pencarian pintar.</p>
                    </div>
                </div>

                <!-- 3 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">Auto-Extract OTP & Salin 1-Klik</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Otomatis mendeteksi kode verifikasi 4–8 digit dari email masuk, menampilkan chip OTP hijau dan tombol Salin instan.</p>
                </div>

                <!-- 4 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] overflow-hidden hover:-translate-y-1 hover:shadow-lg transition flex flex-col">
                    <div class="h-28 bg-gradient-to-r from-indigo-600 to-cyan-500 relative overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&w=1200&q=80" alt="Mailbox permanen SAHAJA ID lintas perangkat" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'" class="w-full h-full object-cover opacity-80">
                    </div>
                    <div class="p-6 flex-1">
                        <h3 class="text-base font-bold mb-1.5">Mailbox Permanen SAHAJA ID</h3>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Masuk dengan SAHAJA ID untuk mendapatkan alamat permanen &#64;{{ config('tempmail.domain') }} yang tersinkron lintas perangkat &amp; menerima notifikasi ekosistem.</p>
                    </div>
                </div>

                <!-- 5 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-[#eaf1fb] dark:bg-[#0842a0]/40 text-[#0b57d0] dark:text-[#a8c7fa] flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">Compose & Kirim Email</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Jendela Tulis mengambang ala Gmail untuk berkirim pesan instan antar mailbox &#64;{{ config('tempmail.domain') }} maupun outbound terkonfigurasi.</p>
                </div>

                <!-- 6 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">Share Read-Only + QR + Burn</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Bagikan inbox hanya-baca via tautan /s/{token} & kode QR, atau aktifkan Burn-After-Read untuk menghapus email setelah dibaca.</p>
                </div>

                <!-- 7 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-[#eaf1fb] dark:bg-[#0842a0]/40 text-[#0b57d0] dark:text-[#a8c7fa] flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">Rename Alamat & Alias Aman</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Ubah nama local-part kapan saja sesuai kebutuhan; alamat lama tetap aktif otomatis sebagai alias selama mailbox berjalan.</p>
                </div>

                <!-- 8 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] overflow-hidden hover:-translate-y-1 hover:shadow-lg transition flex flex-col">
                    <div class="h-28 bg-gradient-to-r from-sky-600 to-blue-800 relative overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=1200&q=80" alt="Integrasi Cloud Sahaja dan Cloudflare Edge" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'" class="w-full h-full object-cover opacity-80">
                    </div>
                    <div class="p-6 flex-1">
                        <h3 class="text-base font-bold mb-1.5">Cloud Sahaja & Telegram Agent</h3>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Simpan salinan email ke Cloud Sahaja serta buat mailbox atau terima notifikasi OTP langsung lewat bot Telegram.</p>
                    </div>
                </div>

                <!-- 9 -->
                <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] p-6 hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="h-11 w-11 rounded-xl bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="text-base font-bold mb-1.5">PWA + Responsif Mobile</h3>
                    <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6]">Bisa di-install layaknya aplikasi native di HP, mendukung notifikasi browser, dark mode penuh, dan drawer mobile yang mulus.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CARA KERJA (4 Steps) -->
    <section id="cara-kerja" class="py-20 bg-white dark:bg-[#0b0f19]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="text-center max-w-2xl mx-auto mb-14 reveal">
                <span class="text-xs font-semibold uppercase tracking-widest text-[#0b57d0] dark:text-[#60a5fa]">Alur Singkat</span>
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight mt-2">Siap Digunakan dalam Hitungan Detik</h2>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ([
                    ['01', 'Buka & Generate Mailbox', 'Pilih masa aktif 1 jam, 1 hari, 7 hari, 30 hari, atau selamanya tanpa perlu membuat akun.'],
                    ['02', 'Gunakan di Layanan Apa Pun', 'Salin alamat sekali klik untuk pendaftaran aplikasi, testing developer, atau verifikasi OTP.'],
                    ['03', 'Email Masuk Otomatis', 'Cloudflare Email Routing & Worker meneruskan email masuk ke inbox dengan auto-refresh 30 detik.'],
                    ['04', 'Salin OTP, Simpan Cloud & Auto-Purge', 'Salin kode OTP 1-klik, simpan email ke Cloud Sahaja, atau biarkan sistem menghapus otomatis saat kedaluwarsa.'],
                ] as $step)
                    <div class="reveal rounded-2xl bg-[#f6f8fc] dark:bg-[#181c25] border border-[#e8eaed] dark:border-[#2d2e30] p-6 relative">
                        <div class="text-3xl font-extrabold text-[#0b57d0]/20 dark:text-[#60a5fa]/25 mb-3">{{ $step[0] }}</div>
                        <h3 class="text-base font-bold mb-2">{{ $step[1] }}</h3>
                        <p class="text-sm text-[#5f6368] dark:text-[#9aa0a6] leading-relaxed">{{ $step[2] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- KEAMANAN & PRIVASI -->
    <section id="keamanan" class="py-20 bg-[#f6f8fc] dark:bg-[#111827] border-y border-[#e8eaed] dark:border-[#1f2937] overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-12 items-center">
            <div class="reveal relative min-w-0 w-full rounded-2xl sm:rounded-3xl overflow-hidden shadow-2xl border border-[#e0e3e7] dark:border-[#2d2e30] bg-gradient-to-br from-slate-900 to-blue-950 h-64 sm:h-96">
                <img
                    src="https://images.unsplash.com/photo-1563986768609-322da13575f3?auto=format&fit=crop&w=1200&q=80"
                    alt="Keamanan jaringan dan isolasi sandbox SAHAJA Mail"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                    onerror="this.style.display='none'"
                    class="w-full h-full object-cover opacity-80"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent flex items-end p-6">
                    <div class="text-white">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">Zero-Script Isolation</span>
                        <h3 class="text-xl font-bold mt-2">Proteksi Berlapis dari Edge hingga Browser</h3>
                    </div>
                </div>
            </div>

            <div class="reveal space-y-5">
                <span class="text-xs font-semibold uppercase tracking-widest text-[#0b57d0] dark:text-[#60a5fa]">Keamanan & Privasi</span>
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Dirancang Aman untuk Penggunaan Harian & Testing</h2>

                <ul class="space-y-3.5 text-sm text-[#444746] dark:text-[#c4c7c5]">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 h-6 w-6 rounded-full bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] flex items-center justify-center shrink-0 text-xs font-bold">1</span>
                        <span><strong>Isolasi XSS Ketat:</strong> Seluruh body email HTML dirender di dalam <code>&lt;iframe sandbox=""&gt;</code> tanpa izin eksekusi script maupun popup.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 h-6 w-6 rounded-full bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] flex items-center justify-center shrink-0 text-xs font-bold">2</span>
                        <span><strong>Token 48-Karakter & Mode Private:</strong> Identitas mailbox memakai token acak tidak tertebak, plus opsi visibilitas Private dengan PIN.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 h-6 w-6 rounded-full bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] flex items-center justify-center shrink-0 text-xs font-bold">3</span>
                        <span><strong>Cloudflare Email Routing & Secret Webhook:</strong> Validasi <code>X-Webhook-Secret</code> konstan, rate limiting ketat, dan proteksi alamat pribadi.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 h-6 w-6 rounded-full bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] flex items-center justify-center shrink-0 text-xs font-bold">4</span>
                        <span><strong>Auto-Purge Terjadwal:</strong> Cron setiap 10 menit menghapus mailbox kedaluwarsa, cascade email, trash lama, beserta file lampirannya.</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- EKOSISTEM SAHAJA SUITE -->
    <section id="ekosistem" class="py-20 bg-white dark:bg-[#0b0f19]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12 reveal">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-widest text-[#0b57d0] dark:text-[#60a5fa]">SAHAJA Suite</span>
                    <h2 class="text-3xl sm:text-4xl font-bold tracking-tight mt-2">Terhubung dengan Ekosistem SAHAJA</h2>
                </div>
                <div class="h-24 w-full md:w-72 rounded-2xl overflow-hidden border border-[#e0e3e7] dark:border-[#2d2e30] bg-gradient-to-r from-slate-800 to-blue-900">
                    <img src="https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=1200&q=80" alt="Ekosistem pengembangan SAHAJA Suite" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'" class="w-full h-full object-cover opacity-80">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <a href="https://sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="reveal group rounded-2xl border border-[#e0e3e7] dark:border-[#2d2e30] bg-[#f6f8fc] dark:bg-[#181c25] p-6 hover:border-[#0b57d0] dark:hover:border-[#60a5fa] transition">
                    <div class="text-xs font-semibold text-[#0b57d0] dark:text-[#a8c7fa] mb-2">AI Assistant</div>
                    <h3 class="text-lg font-bold group-hover:text-[#0b57d0] dark:group-hover:text-[#a8c7fa]">SAHAJA AI</h3>
                    <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] mt-2">Platform asisten AI modern dalam ekosistem SAHAJA Suite.</p>
                </a>

                <a href="https://cloud.sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="reveal group rounded-2xl border border-[#e0e3e7] dark:border-[#2d2e30] bg-[#f6f8fc] dark:bg-[#181c25] p-6 hover:border-[#0b57d0] dark:hover:border-[#60a5fa] transition">
                    <div class="text-xs font-semibold text-sky-600 dark:text-sky-400 mb-2">Cloud Storage</div>
                    <h3 class="text-lg font-bold group-hover:text-[#0b57d0] dark:group-hover:text-[#a8c7fa]">Cloud Sahaja</h3>
                    <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] mt-2">Penyimpanan cloud pribadi untuk arsip salinan email penting dan lampiran.</p>
                </a>

                <a href="https://store.sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="reveal group rounded-2xl border border-[#e0e3e7] dark:border-[#2d2e30] bg-[#f6f8fc] dark:bg-[#181c25] p-6 hover:border-[#0b57d0] dark:hover:border-[#60a5fa] transition">
                    <div class="text-xs font-semibold text-amber-600 dark:text-amber-400 mb-2">Digital Store</div>
                    <h3 class="text-lg font-bold group-hover:text-[#0b57d0] dark:group-hover:text-[#a8c7fa]">SAHAJA Store</h3>
                    <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] mt-2">Katalog produk digital dan layanan mandiri dari ekosistem SAHAJA.</p>
                </a>

                <a href="{{ route('home') }}" class="reveal group rounded-2xl border-2 border-[#0b57d0] dark:border-[#60a5fa] bg-[#eaf1fb]/70 dark:bg-[#0842a0]/30 p-6 transition">
                    <div class="text-xs font-semibold text-emerald-700 dark:text-emerald-300 mb-2">Aktif Sekarang</div>
                    <h3 class="text-lg font-bold text-[#001d35] dark:text-white">SAHAJA Mail →</h3>
                    <p class="text-xs text-[#444746] dark:text-[#c4c7c5] mt-2">Buka webmail sementara bergaya Gmail langsung di browser Anda.</p>
                </a>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="py-20 bg-[#f6f8fc] dark:bg-[#111827] border-t border-[#e8eaed] dark:border-[#1f2937]">
        <div class="max-w-3xl mx-auto px-4 sm:px-6">
            <div class="text-center mb-12 reveal">
                <span class="text-xs font-semibold uppercase tracking-widest text-[#0b57d0] dark:text-[#60a5fa]">Pertanyaan Umum</span>
                <h2 class="text-3xl font-bold tracking-tight mt-2">FAQ SAHAJA Mail</h2>
            </div>

            <div class="space-y-3">
                @foreach ([
                    ['Apakah SAHAJA Mail gratis dan butuh registrasi?', 'Sepenuhnya gratis dan tanpa registrasi. Identitas mailbox Anda disimpan otomatis di localStorage browser dengan token acak 48 karakter.'],
                    ['Berapa lama alamat email sementara aktif?', 'Anda bisa memilih masa aktif 1 jam, 1 hari, 7 hari, 30 hari, atau selamanya. Mailbox berbatas waktu juga bisa diperpanjang hingga 5x.'],
                    ['Apakah bisa menerima kode OTP verifikasi?', 'Ya. Email masuk via Cloudflare Email Routing dan sistem otomatis mengekstrak kode OTP 4–8 digit agar bisa disalin 1 klik.'],
                    ['Apakah aman membuka email HTML?', 'Aman. Seluruh body email HTML dirender di dalam iframe sandbox="" kosong yang memblokir JavaScript, form, dan popup.'],
                    ['Apakah bisa mengirim email keluar?', 'Anda dapat langsung mengirim email internal antar mailbox @sahaja-ai.my.id, serta pengiriman eksternal jika outbound Worker telah diaktifkan.'],
                    ['Bagaimana data dihapus setelah kedaluwarsa?', 'Scheduler server berjalan setiap 10 menit untuk menghapus mailbox yang kedaluwarsa beserta seluruh email, lampiran, dan sampah > 7 hari.'],
                ] as $idx => $item)
                    <div class="reveal rounded-2xl bg-white dark:bg-[#181c25] border border-[#e0e3e7] dark:border-[#2d2e30] overflow-hidden">
                        <button
                            type="button"
                            @click="toggleFaq({{ $idx }})"
                            class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left text-sm sm:text-base font-semibold cursor-pointer"
                        >
                            <span>{{ $item[0] }}</span>
                            <svg class="w-5 h-5 shrink-0 text-[#5f6368] transition-transform" :class="openFaq === {{ $idx }} && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-cloak x-transition class="px-5 pb-4 text-sm text-[#5f6368] dark:text-[#9aa0a6] leading-relaxed">
                            {{ $item[1] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- FINAL CTA BANNER -->
    <section class="py-16 px-4 sm:px-6 bg-white dark:bg-[#0b0f19]">
        <div class="reveal max-w-5xl mx-auto rounded-3xl bg-gradient-to-r from-[#0b57d0] via-[#1a73e8] to-[#0284c7] p-8 sm:p-12 text-center text-white shadow-2xl">
            <h2 class="text-2xl sm:text-4xl font-bold tracking-tight">Siap Membuat Alamat Email Sementara?</h2>
            <p class="mt-3 text-sm sm:text-base text-blue-100 max-w-xl mx-auto">
                Langsung buka aplikasi SAHAJA Mail tanpa login. Mailbox lama di browser Anda tetap tersimpan otomatis.
            </p>
            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                @auth
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-8 h-12 rounded-full bg-white text-[#0b57d0] hover:bg-blue-50 font-bold text-sm sm:text-base shadow-lg transition">
                        <span>Buka Aplikasi Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                @else
                    <a href="{{ route('auth.sahaja-id.redirect') }}" class="inline-flex items-center gap-2.5 px-7 h-12 rounded-full bg-white text-[#0b57d0] hover:bg-blue-50 font-bold text-sm sm:text-base shadow-lg transition">
                        <img src="https://cdn.dbimg.app/O7azLAxM.png" alt="auth sahaja.png" class="h-6 w-6 object-contain">
                        <span>Masuk dengan SAHAJA ID</span>
                    </a>
                    <a href="{{ route('home') }}" class="inline-flex items-center px-6 h-12 rounded-full border border-white/40 text-white hover:bg-white/10 font-semibold text-sm sm:text-base transition">
                        Coba Gratis Tanpa Login
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="border-t border-[#e8eaed] dark:border-[#1f2937] bg-[#f6f8fc] dark:bg-[#0b0f19] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <div>
                <div class="h-12 flex items-center overflow-hidden mb-2">
                    <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-32 w-auto max-w-none object-contain -mx-3">
                </div>
                <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6] leading-relaxed">
                    Layanan email sementara self-hosted yang cepat, aman, dan terintegrasi dalam ekosistem SAHAJA Suite.
                </p>
            </div>

            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-3">Produk</div>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('home') }}" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">Buka Aplikasi (/app)</a></li>
                    <li><a href="#fitur" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">Fitur Utama</a></li>
                    <li><a href="#cara-kerja" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">Cara Kerja</a></li>
                    <li><a href="#faq" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">FAQ</a></li>
                </ul>
            </div>

            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-3">Ekosistem</div>
                <ul class="space-y-2 text-xs">
                    <li><a href="https://sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">SAHAJA AI</a></li>
                    <li><a href="https://cloud.sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">Cloud Sahaja</a></li>
                    <li><a href="https://store.sahaja-ai.my.id" target="_blank" rel="noopener noreferrer" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">SAHAJA Store</a></li>
                </ul>
            </div>

            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-3">Keamanan & Admin</div>
                <ul class="space-y-2 text-xs">
                    <li><a href="#keamanan" class="hover:text-[#0b57d0] dark:hover:text-[#a8c7fa]">Arsitektur Privasi</a></li>
                </ul>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 mt-10 pt-6 border-t border-[#e8eaed] dark:border-[#1f2937] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#5f6368] dark:text-[#9aa0a6]">
            <span>© {{ date('Y') }} SAHAJA Suite — Faqih Hidayah. All rights reserved.</span>
            <span>Domain: {{ config('tempmail.domain') }}</span>
        </div>
    </footer>

</body>
</html>

