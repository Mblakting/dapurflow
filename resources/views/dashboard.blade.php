@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
$statusLabels = config('dapurflow.status_labels');
$statusColors = [
    'pending' => '#D97706', 'confirmed' => '#64748B', 'prepping' => '#0284C7',
    'quality_check' => '#7C3AED', 'ready' => '#059669', 'delivered' => '#059669', 'cancelled' => '#DC2626',
];
$statusChartLabels = collect(array_keys($statusBreakdown))->map(fn ($status) => $statusLabels[$status] ?? $status)->values();
$statusChartData = collect(array_values($statusBreakdown))->values();
$statusChartColors = collect(array_keys($statusBreakdown))->map(fn ($status) => $statusColors[$status] ?? '#64748B')->values();
$formatQuantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if(auth()->user()->role === 'admin')
            <x-kpi-card label="Omzet Bulan Ini" :value="'Rp '.number_format((float)$kpi['revenue_month'],0,',','.')" subtext="Pendapatan pesanan aktif" color="amber"/>
            <x-kpi-card label="Profit & Margin" :value="'Rp '.number_format((float)$kpi['gross_profit'],0,',','.')" :subtext="number_format((float)$kpi['margin_pct'],2,',','.').'% margin kotor'" color="emerald"/>
        @else
            <x-kpi-card label="Pesanan Aktif" :value="$kpi['active_orders']" subtext="Menunggu sampai siap" color="amber"/>
            <x-kpi-card label="Porsi 7 Hari" :value="number_format($kpi['future_portions'],0,',','.')" subtext="Pesanan mendatang aktif" color="sky"/>
        @endif
        @if(auth()->user()->role === 'admin')
            <x-kpi-card label="Pesanan Aktif" :value="$kpi['active_orders']" subtext="Pending sampai ready" color="sky"/>
        @endif
        <x-kpi-card label="Bahan Kritis" :value="$kpi['critical_ingredients']" subtext="Stok minimum atau lebih rendah" color="red"/>
        @if(auth()->user()->role === 'operator')
            <x-kpi-card label="Perlu Diproses" :value="$needsProcessing" subtext="Terkonfirmasi & diproses" color="emerald"/>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-3">
            <h2 class="font-bold text-slate-800">{{ auth()->user()->role === 'admin' ? 'Omzet vs HPP — 14 Hari' : 'Porsi Terjadwal vs Kapasitas — 7 Hari' }}</h2>
            <div class="relative mt-5 h-72">
                <canvas id="primaryChart" class="h-full w-full"></canvas>
            </div>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <h2 class="font-bold text-slate-800">Komposisi Status Pesanan</h2>
            <div class="relative mt-5 h-72">
                <canvas id="statusChart" class="h-full w-full"></canvas>
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between"><h2 class="font-bold">Peringatan Kapasitas 7 Hari</h2><a href="{{ route('bom-planner') }}" class="text-sm font-semibold text-saffron">BOM Planner</a></div>
            <div class="mt-4 space-y-4">
                @forelse($capacityAlerts as $alert)
                    <div>
                        <div class="flex justify-between text-sm"><span>{{ \Carbon\Carbon::parse($alert['event_date'])->format('d/m/Y') }}</span><span class="tabular-nums">{{ $alert['total_portions'] }}/{{ $alert['capacity'] }} porsi</span></div>
                        <div class="mt-2 h-2 rounded bg-slate-100"><div class="h-2 rounded {{ $alert['status'] === 'overload' ? 'bg-red-600' : ($alert['status'] === 'padat' ? 'bg-amber-600' : 'bg-emerald-600') }}" style="width: {{ min(100, $alert['utilization_pct']) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada pesanan mendatang yang melebihi ambang kapasitas.</p>
                @endforelse
            </div>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between"><h2 class="font-bold">Bahan Kritis</h2><a href="{{ route('bom-planner') }}" class="text-sm font-semibold text-saffron">Daftar Belanja</a></div>
            <div class="mt-4 divide-y">
                @forelse($criticalItems as $item)
                    <div class="flex justify-between py-3 text-sm"><span>{{ $item->name }}</span><span class="tabular-nums text-red-700">{{ $formatQuantity($item->stock_qty) }} / {{ $formatQuantity($item->min_stock) }} {{ $item->unit }}</span></div>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada bahan di bawah stok minimum.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-bold">7 Pesanan Aktif Terjadwal</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="px-4 py-3">Kode</th><th>Pelanggan</th><th>Tanggal</th><th class="text-right">Porsi</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y">
                @forelse($activeScheduledOrders as $order)
                    @php $portions = $order->items->sum('quantity'); @endphp
                    <tr><td class="px-4 py-3 font-mono text-xs">{{ $order->order_code }}</td><td>{{ $order->customer->name }}</td><td class="tabular-nums">{{ $order->event_date->format('d/m/Y') }}</td><td class="text-right tabular-nums">{{ number_format($portions,0,',','.') }}</td><td><x-status-badge :status="$order->status"/></td><td class="pr-4 text-right"><a href="{{ route('orders.show',$order) }}" class="text-saffron">Detail</a></td></tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada pesanan aktif.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const trendLabels = @json($trend['labels']);
    const statusLabels = @json($statusChartLabels);
    const statusData = @json($statusChartData);
    const statusColors = @json($statusChartColors);
    const capacity = @json($capacityAlerts);
    const numberFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    @if(auth()->user()->role === 'admin')
    new window.Chart(document.getElementById('primaryChart'), {
        type: 'line',
        data: { labels: trendLabels, datasets: [
            { label: 'Omzet', data: @json($trend['revenue']), borderColor: '#D97706', backgroundColor: '#D97706', tension: 0.25 },
            { label: 'HPP', data: @json($trend['hpp']), borderColor: '#1E293B', backgroundColor: '#1E293B', tension: 0.25 }
        ]},
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { ticks: { callback: value => numberFormat.format(value) } } }, plugins: { legend: { position: 'bottom' } } }
    });
    @else
    new window.Chart(document.getElementById('primaryChart'), {
        type: 'bar',
        data: { labels: capacity.map(x => x.event_date), datasets: [
            { label: 'Porsi Terjadwal', data: capacity.map(x => x.total_portions), backgroundColor: '#D97706' },
            { label: 'Kapasitas', data: capacity.map(x => x.capacity), type: 'line', borderColor: '#1E293B', borderDash: [5,5], pointRadius: 0 }
        ]},
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { ticks: { callback: value => numberFormat.format(value) } } }, plugins: { legend: { position: 'bottom' } } }
    });
    @endif
    new window.Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: statusColors }]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endsection
