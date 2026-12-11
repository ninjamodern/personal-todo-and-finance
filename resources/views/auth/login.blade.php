<!DOCTYPE html>
<html lang="id" data-theme="{{ \App\Models\AppSetting::getValue('ui_theme', 'emerald') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-brand-50/40 to-slate-100 flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg shadow-slate-200/70 border border-slate-200/80 p-8">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-xl bg-brand-600 text-white flex items-center justify-center text-xl font-bold shadow-sm">
                ✓
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900">Todo KangmasAzy</h1>
                <p class="text-xs text-slate-500">Todo List, Google Calendar &amp; Habit Tracker</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="admin@kangmasazy.com"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" checked class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button
                type="submit"
                class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm shadow-sm transition cursor-pointer"
            >
                Masuk
            </button>
        </form>
    </div>
</body>
</html>
