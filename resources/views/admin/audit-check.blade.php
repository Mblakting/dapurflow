@extends('layouts.app')
@section('title', 'Audit Log — Uji Akses')
@section('content')
<div class="rounded-xl border border-emerald-200 bg-white p-8">
    <p class="text-xs font-bold uppercase text-emerald-700">Akses Admin Berhasil</p>
    <h2 class="mt-2 text-2xl font-bold">Route khusus administrator aktif</h2>
    <p class="mt-2 text-sm text-slate-500">Halaman ini dilindungi middleware <code>role:admin</code>.</p>
</div>
@endsection
