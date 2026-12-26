@extends('layouts.app')
@section('title', 'BOM Planner')
@section('content')
@php($formatQuantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ','))
<div x-data="{ tab: 'shopping' }">
    <div class="mb-5 flex gap-2">
        <button @click="tab='shopping'" :class="tab==='shopping' ? 'bg-saffron text-white' : 'border border-slate-300'" class="rounded px-4 py-2">Daftar Belanja Aktif</button>
        <button @click="tab='whatif'" :class="tab==='whatif' ? 'bg-saffron text-white' : 'border border-slate-300'" class="rounded px-4 py-2">Simulasi What-If</button>
    </div>
    <section x-show="tab==='shopping'" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex justify-between">
            <h2 class="font-bold">Daftar Belanja Aktif</h2>
            <button onclick="window.print()" class="print:hidden rounded border px-3 py-2 text-sm">Cetak Daftar Belanja</button>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-slate-500">
                    <tr>
                        <th class="py-3 text-left">Bahan</th>
                        <th class="text-right">Kurang</th>
                        @if(auth()->user()->role === 'admin')
                            <th class="text-right">Estimasi Biaya</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($shoppingList as $row)
                        <tr class="border-t">
                            <td class="py-3">{{ $row['name'] }}</td>
                            <td class="text-right tabular-nums">{{ $formatQuantity($row['deficit_qty']) }} {{ $row['unit'] }}</td>
                            @if(auth()->user()->role === 'admin')
                                <td class="text-right tabular-nums">Rp {{ number_format((float) $row['estimated_restock_cost'], 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->role === 'admin' ? 3 : 2 }}" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada kekurangan bahan dari pesanan aktif.
                                <a href="{{ route('orders.create') }}" class="ml-1 font-semibold text-saffron">Buat pesanan</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section x-show="tab==='whatif'" class="rounded-xl border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">Gunakan halaman Buat Pesanan untuk simulasi what-if. Preview BOM dipakai ulang lewat endpoint yang sama.</p>
        <a href="{{ route('orders.create') }}" class="mt-3 inline-block rounded bg-saffron px-4 py-2 text-white">Buka Kalkulator Pesanan</a>
    </section>
</div>
@endsection
