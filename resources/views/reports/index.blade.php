@extends('layouts.app')
@section('title', 'Analitik & SQL')
@section('content')
@php($formatQuantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ','))
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3 print:hidden">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap gap-2">
            <label class="text-xs text-slate-500">Dari<input name="from" type="date" value="{{ $from }}" class="ml-2 rounded border px-3 py-2 text-slate-900"></label>
            <label class="text-xs text-slate-500">Sampai<input name="to" type="date" value="{{ $to }}" class="ml-2 rounded border px-3 py-2 text-slate-900"></label>
            <button class="rounded bg-saffron px-4 py-2 text-white">Terapkan</button>
            <a href="{{ route('reports.index') }}" class="rounded border border-slate-300 px-4 py-2">Reset</a>
        </form>
        <div class="flex gap-2">
            <button onclick="window.print()" class="rounded border border-slate-300 px-4 py-2">Cetak Laporan</button>
            <a href="{{ route('reports.export-csv', ['type'=>'menu','from'=>$from,'to'=>$to]) }}" class="rounded bg-slatebrand px-4 py-2 text-white">Export CSV Menu</a>
        </div>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Matrix Profitabilitas Menu</h2>
        <div class="relative mt-5 h-80">
            <canvas id="profitMatrix" class="h-full w-full"></canvas>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-3 py-3 text-left">Menu</th><th>Kuadran</th><th class="text-right">Porsi</th><th class="text-right">Omzet</th><th class="text-right">HPP</th><th class="text-right">Laba Kotor</th><th class="text-right">Margin</th></tr></thead>
                <tbody class="divide-y">
                @forelse($matrix as $row)
                    <tr><td class="px-3 py-3">{{ $row['name'] }}</td><td class="text-center">{{ $row['quadrant'] }}</td><td class="text-right tabular-nums">{{ number_format($row['total_qty'],0,',','.') }}</td><td class="text-right tabular-nums">Rp {{ number_format((float)$row['total_revenue'],0,',','.') }}</td><td class="text-right tabular-nums">Rp {{ number_format((float)$row['total_hpp'],0,',','.') }}</td><td class="text-right tabular-nums">Rp {{ number_format((float)$row['gross_profit'],0,',','.') }}</td><td class="text-right tabular-nums">{{ number_format((float)$row['margin_pct'],2,',','.') }}%</td></tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">Belum ada data profitabilitas pada rentang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between"><h2 class="font-bold">Forecast Kebutuhan Bahan 7 Hari</h2><a href="{{ route('reports.export-csv', ['type'=>'ingredients']) }}" class="print:hidden text-sm font-semibold text-saffron">Export CSV Bahan</a></div>
        <p class="mt-2 text-xs text-slate-500">Estimasi statistik Weighted Moving Average (bobot 0,4 / 0,3 / 0,2 / 0,1) dari data simulasi — bukan prediksi absolut.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-3 py-3 text-left">Bahan</th><th class="text-right">Forecast</th><th class="text-right">Terjadwal</th><th class="text-right">Stok</th><th class="text-right">Kebutuhan</th><th class="text-right">Belanja</th></tr></thead>
                <tbody class="divide-y">
                @forelse($forecast as $row)
                    <tr><td class="px-3 py-3">{{ $row['name'] }}</td><td class="text-right tabular-nums">{{ $formatQuantity($row['forecast_qty']) }} {{ $row['unit'] }}</td><td class="text-right tabular-nums">{{ $formatQuantity($row['scheduled_qty']) }} {{ $row['unit'] }}</td><td class="text-right tabular-nums">{{ $formatQuantity($row['current_stock']) }} {{ $row['unit'] }}</td><td class="text-right tabular-nums">{{ $formatQuantity($row['projected_need']) }} {{ $row['unit'] }}</td><td class="text-right tabular-nums font-semibold">Rp {{ number_format((float)$row['estimated_cost'],0,',','.') }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">Belum ada riwayat yang cukup untuk forecast.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 print:hidden">
        <h2 class="font-bold">Referensi Query SQL</h2>
        <p class="mt-2 text-sm text-slate-500">Query evaluasi tersedia pada <code>database/sql/analytics_queries.sql</code> dan selaras dengan layanan analitik aplikasi.</p>
        <a href="{{ url('database/sql/analytics_queries.sql') }}" class="mt-3 inline-block text-sm font-semibold text-saffron">Lihat File SQL</a>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const matrix = @json($matrix);
    const numberFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    new window.Chart(document.getElementById('profitMatrix'), {
        type: 'bar',
        data: {
            labels: matrix.map(row => row.name),
            datasets: [
                { label: 'Omzet', data: matrix.map(row => Number(row.total_revenue)), backgroundColor: '#D97706' },
                { label: 'HPP', data: matrix.map(row => Number(row.total_hpp)), backgroundColor: '#1E293B' }
            ]
        },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}}, scales:{y:{beginAtZero:true,ticks:{callback:value=>numberFormat.format(value)}}} }
    });
});
</script>
@endsection
