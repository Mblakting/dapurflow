@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="space-y-6">
    @foreach($capacityAlerts as $alert)
        <x-flash-alert type="warning">Kapasitas tanggal {{ \Carbon\Carbon::parse($alert->event_date)->format('d/m/Y') }}: {{ number_format($alert->total_portions) }} porsi melampaui batas harian {{ number_format(config('dapurflow.daily_capacity_portions')) }} porsi.</x-flash-alert>
    @endforeach
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi-card label="Pesanan Aktif" :value="$activeOrders" subtext="Pending sampai siap" color="amber"/>
        <x-kpi-card label="Bahan Kritis" :value="$criticalIngredients" subtext="Di bawah stok minimum" color="red"/>
        <x-kpi-card label="Porsi 7 Hari" :value="number_format($futurePortions)" subtext="Pesanan aktif mendatang" color="sky"/>
        <x-kpi-card label="Total Pelanggan" :value="$customerCount" subtext="Personal, korporasi, event" color="emerald"/>
    </div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-bold text-slate-800">Pesanan Mendatang Terbaru</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Porsi</th><th class="px-5 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($upcomingOrders as $order)
                    <tr><td class="px-5 py-3 font-semibold tabular-nums">{{ $order->order_code }}</td><td class="px-5 py-3">{{ $order->customer->name }}</td><td class="px-5 py-3 tabular-nums">{{ $order->event_date->format('d/m/Y') }}</td><td class="px-5 py-3 tabular-nums">{{ number_format($order->items->sum('quantity')) }}</td><td class="px-5 py-3"><x-status-badge :status="$order->status"/></td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada pesanan mendatang aktif.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
