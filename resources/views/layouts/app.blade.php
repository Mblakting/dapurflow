<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="DapurFlow — platform operasional, BOM, produksi, pembayaran, dan analitik katering.">
    <title>@yield('title', 'DapurFlow — Smart Catering Operations')</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900" x-data="{ sidebarOpen:false }">
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 bg-slatebrand text-slate-200 transition-transform lg:translate-x-0">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold text-white">DapurFlow</a>
            <button @click="sidebarOpen=false" class="lg:hidden">✕</button>
        </div>
        <nav class="space-y-1 px-3 py-4 text-sm">
            <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('dashboard') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Dashboard</a>
            <a href="{{ route('orders.index') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('orders.*') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Pesanan</a>
            <a href="{{ route('orders.create') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('orders.create') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Kalkulator BOM &amp; Pesanan</a>
            <a href="{{ route('bom-planner') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('bom-planner') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">BOM Planner</a>
            <a href="{{ route('ingredients.index') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('ingredients.*') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Bahan Baku</a>
            <a href="{{ route('customers.index') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('customers.*') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Pelanggan</a>
            @if(auth()->user()->role === 'admin')
                <div class="my-3 border-t border-slate-700"></div>
                <a href="{{ route('menus.index') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('menus.*') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Menu &amp; Resep</a>
                <a href="{{ route('reports.index') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('reports.*') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Analitik &amp; SQL</a>
                <a href="{{ route('audit-logs') }}" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('audit-logs') ? 'bg-saffron text-white' : 'hover:bg-slate-700' }}">Audit Log</a>
            @endif
        </nav>
    </aside>
    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-8">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen=true" class="lg:hidden">☰</button>
                <h1 class="font-bold text-slate-800">@yield('title', 'Dashboard')</h1>
                @if(config('dapurflow.demo_mode'))<span class="hidden rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 sm:inline">Lingkungan Contoh — Data Simulasi</span>@endif
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden text-right sm:block"><p class="text-sm font-semibold">{{ auth()->user()->name }}</p><p class="text-xs capitalize text-slate-500">{{ auth()->user()->role }}</p></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Logout</button></form>
            </div>
        </header>
        <main class="p-4 lg:p-8">@yield('content')</main>
    </div>
</body>
</html>
