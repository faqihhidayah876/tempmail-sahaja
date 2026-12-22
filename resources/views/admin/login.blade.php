<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — SAHAJA Mail</title>
    <link rel="icon" type="image/png" href="https://cdn.dbimg.app/M4mw49WL.png">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col items-center text-center mb-6">
            <div class="h-20 flex items-center justify-center overflow-hidden mb-1">
                <img src="https://cdn.dbimg.app/4Ovs1cD1.png" alt="logo-samping-tempmail-sahaja.png" class="h-44 w-auto max-w-none object-contain">
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Masuk ke panel administrator</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-3 py-2.5 rounded-lg bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-200 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                >
            </div>

            <button
                type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition cursor-pointer"
            >
                Login
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 text-center">
            <a href="{{ route('home') }}" class="text-xs text-slate-500 hover:text-blue-600 dark:text-slate-400">
                ← Kembali ke SAHAJA Mail
            </a>
        </div>
    </div>
</body>
</html>

