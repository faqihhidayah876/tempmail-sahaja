<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — SAHAJA Mail</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="h-full bg-[#f6f8fc] dark:bg-[#1f1f1f] text-[#1f1f1f] dark:text-[#e3e3e3] flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-sm bg-white dark:bg-[#1e1f20] border border-[#e0e3e7] dark:border-[#3c4043] rounded-2xl p-7 shadow-lg">
        <div class="flex flex-col items-center text-center mb-6">
            <div class="h-20 flex items-center justify-center overflow-hidden mb-1">
                <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-44 w-auto max-w-none object-contain">
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#d3e3fd] dark:bg-[#0842a0] text-[#001d35] dark:text-[#d3e3fd] mb-2">Admin Panel</span>
            <p class="text-xs text-[#5f6368] dark:text-[#9aa0a6]">Masuk untuk mengelola SAHAJA Mail</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-200 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-3.5 text-sm focus:border-[#0b57d0] focus:bg-white dark:focus:bg-[#303134] focus:outline-none transition"
                >
            </div>

            <div>
                <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-[#5f6368] dark:text-[#9aa0a6] mb-1.5">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="w-full h-11 rounded-xl border border-[#e0e3e7] dark:border-[#3c4043] bg-[#f6f8fc] dark:bg-[#2d2e30] px-3.5 text-sm focus:border-[#0b57d0] focus:bg-white dark:focus:bg-[#303134] focus:outline-none transition"
                >
            </div>

            <button
                type="submit"
                class="w-full h-11 rounded-full bg-[#0b57d0] hover:bg-[#0842a0] text-white text-sm font-semibold shadow-sm transition cursor-pointer"
            >
                Login
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-[#f1f3f4] dark:border-[#2d2e30] text-center">
            <a href="{{ route('home') }}" class="text-xs text-[#5f6368] hover:text-[#0b57d0] dark:text-[#9aa0a6] dark:hover:text-[#a8c7fa]">
                ← Kembali ke SAHAJA Mail
            </a>
        </div>
    </div>
</body>
</html>
