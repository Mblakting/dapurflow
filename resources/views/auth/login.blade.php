<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Masuk ke DapurFlow untuk mengelola pesanan, BOM, stok, produksi, dan analitik katering.">
    <title>Masuk — DapurFlow</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50" x-data="{ showPassword: false, email: '', password: '' }">
    <main class="grid min-h-screen lg:grid-cols-2">
        <section class="hidden flex-col justify-between bg-slatebrand p-12 text-white lg:flex">
            <div class="flex items-center gap-3">
                <div class="rounded-xl bg-saffron p-3">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 11h16M6 11V7h12v4M7 11v8h10v-8M9 7V4m6 3V4" stroke-width="1.8"/></svg>
                </div>
                <div><p class="text-xl font-bold">DapurFlow</p><p class="text-xs text-slate-300">Smart Catering Intelligence</p></div>
            </div>
            <div class="max-w-lg">
                <h1 class="text-4xl font-bold leading-tight">Operasional katering, terukur dari dapur sampai pelanggan.</h1>
                <div class="mt-8 grid gap-4 text-sm text-slate-200">
                    <p>✓ BOM otomatis & HPP per porsi</p><p>✓ Pelacakan pesanan dengan QR</p><p>✓ Analitik kapasitas dan margin</p>
                </div>
            </div>
            <p class="text-xs text-slate-400">Mode operasional UMKM katering Jawa Tengah</p>
        </section>
        <section class="flex items-center justify-center p-6">
            <div class="w-full max-w-md">
                <h2 class="text-3xl font-bold text-slate-900">Masuk ke DapurFlow</h2>
                <p class="mt-2 text-sm text-slate-500">Gunakan akun admin atau operator.</p>
                @if($errors->any())
                    <x-flash-alert type="error" class="mt-5">{{ $errors->first() }}</x-flash-alert>
                @endif
                <form class="mt-7 space-y-5" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                        <input x-model="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-4 py-3 focus:border-saffron focus:outline-none focus:ring-2 focus:ring-amber-100">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                        <div class="relative">
                            <input x-model="password" name="password" :type="showPassword ? 'text' : 'password'" required class="w-full rounded-lg border border-slate-300 px-4 py-3 pr-12 focus:border-saffron focus:outline-none focus:ring-2 focus:ring-amber-100">
                            <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-3 text-slate-500" x-text="showPassword ? 'Sembunyikan' : 'Lihat'"></button>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-saffron"> Ingat sesi saya</label>
                    <button class="w-full rounded-lg bg-saffron px-4 py-3 font-semibold text-white hover:bg-amber-700">Masuk</button>
                </form>
                @if(app()->environment('local') && config('dapurflow.demo_mode'))
                    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                        <p class="font-bold text-amber-900">Akun Contoh Lokal</p>
                        <div class="mt-3 grid gap-2">
                            <button type="button" @click="email='admin@dapurflow.local'; password='AdminDemo123!'" class="rounded border border-amber-300 bg-white px-3 py-2 text-left">Isi akun Admin</button>
                            <button type="button" @click="email='operator@dapurflow.local'; password='OperatorDemo123!'" class="rounded border border-amber-300 bg-white px-3 py-2 text-left">Isi akun Operator</button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
