@extends('layouts.app')
@section('title','Buat Pesanan & Preview BOM')
@section('content')
@php
$menuData=$menus->map(fn($m)=>['id'=>$m->id,'name'=>$m->name,'selling_price'=>(float)$m->selling_price,'min_order_qty'=>$m->min_order_qty])->values();
@endphp
<form method="POST" action="{{route('orders.store')}}" x-data='{
 eventDate:"{{old("event_date",now()->toDateString())}}", items:@json([["menu_item_id"=>"","quantity"=>10]]),
 preview:{items_summary:[],materials:[],capacity:{status:"aman",projected_portions:0,capacity:300,utilization_pct:0}},
 menus:@json($menuData), isLoading:false,
 formatNumber(value,digits=3){return new Intl.NumberFormat("id-ID",{maximumFractionDigits:digits}).format(Number(value||0))},
 formatPercent(value,digits=2){return new Intl.NumberFormat("id-ID",{minimumFractionDigits:digits,maximumFractionDigits:digits}).format(Number(value||0))},
 formatRupiah(value){return new Intl.NumberFormat("id-ID",{style:"currency",currency:"IDR",maximumFractionDigits:0}).format(Number(value||0))},
 add(){this.items.push({menu_item_id:"",quantity:10})},
 minQty(id){const m=this.menus.find(x=>x.id==id);return m?m.min_order_qty:1},
 async previewBom(){this.isLoading=true;try{const r=await fetch("{{route("orders.preview-bom")}}",{method:"POST",headers:{"Content-Type":"application/json","X-CSRF-TOKEN":"{{csrf_token()}}","Accept":"application/json"},body:JSON.stringify({event_date:this.eventDate,items:this.items})});const d=await r.json();if(r.ok)this.preview=d;}finally{this.isLoading=false}}
}' @input.debounce.350ms="previewBom()" class="grid gap-6 lg:grid-cols-3">
@csrf
<div class="space-y-5 rounded-xl border bg-white p-6 lg:col-span-2">
<div class="grid gap-4 sm:grid-cols-2"><label>Pelanggan<select name="customer_id" class="mt-1 w-full rounded border px-3 py-2" required><option value="">Pilih pelanggan</option>@foreach($customers as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach</select></label><label>Tanggal Acara<input x-model="eventDate" name="event_date" type="date" value="{{old('event_date',now()->toDateString())}}" class="mt-1 w-full rounded border px-3 py-2" required></label><label>Jam Acara<input name="event_time" type="time" value="{{old('event_time')}}" class="mt-1 w-full rounded border px-3 py-2"></label><label>Alamat Kirim<input name="delivery_address" class="mt-1 w-full rounded border px-3 py-2"></label></div>
<label class="block">Catatan<textarea name="notes" class="mt-1 w-full rounded border px-3 py-2"></textarea></label>
<div><div class="mb-3 flex justify-between"><h3 class="font-bold">Menu Pesanan</h3><button type="button" @click="add()" class="rounded bg-saffron px-3 py-1 text-sm text-white">Tambah Menu</button></div><template x-for="(item,index) in items" :key="index"><div class="mb-2 grid gap-2 rounded border p-3 sm:grid-cols-12"><select :name="`items[${index}][menu_item_id]`" x-model="item.menu_item_id" @change="item.quantity=minQty(item.menu_item_id)" class="sm:col-span-7 rounded border px-2 py-2"><option value="">Pilih menu</option><template x-for="m in menus" :key="m.id"><option :value="m.id" x-text="m.name"></option></template></select><input :name="`items[${index}][quantity]`" x-model.number="item.quantity" type="number" min="1" class="sm:col-span-3 rounded border px-2 py-2"><button type="button" @click="items.splice(index,1)" class="text-red-600">Hapus</button></div></template></div>
@if($errors->any())<x-flash-alert type="error">{{$errors->first()}}</x-flash-alert>@endif
</div>
<aside class="h-fit rounded-xl border bg-white p-5 lg:sticky lg:top-24">
<button type="button" @click="previewBom()" class="w-full rounded bg-saffron py-2 font-semibold text-white">Hitung Kebutuhan &amp; BOM</button>
<div class="mt-4 rounded-lg border p-3"><p class="text-xs text-slate-500">Kapasitas Harian Dapur</p><p class="mt-1 font-bold" x-text="preview.capacity.status.toUpperCase()"></p><p class="text-sm tabular-nums" x-text="formatNumber(preview.capacity.projected_portions,0)+' / '+formatNumber(preview.capacity.capacity,0)+' porsi ('+formatNumber(preview.capacity.utilization_pct,1)+'%)'"></p></div>
@if(auth()->user()->role==='admin')<div class="mt-4 space-y-2 text-sm"><p>Total Harga <strong class="float-right tabular-nums" x-text="formatRupiah(preview.total_amount)"></strong></p><p>Total HPP <strong class="float-right tabular-nums" x-text="formatRupiah(preview.total_hpp)"></strong></p><p>Margin <strong class="float-right tabular-nums" x-text="formatPercent(preview.margin_pct,2)+'%'"></strong></p></div>@endif
<div class="mt-5"><h4 class="mb-2 font-bold">Kecukupan Bahan</h4><template x-for="m in preview.materials" :key="m.ingredient_id"><div class="mb-2 flex justify-between border-b pb-2 text-sm"><div><p x-text="m.name"></p><p class="text-xs" :class="m.status=='defisit'?'text-red-600':(m.status=='menipis'?'text-amber-700':'text-emerald-700')" x-text="m.status.toUpperCase()"></p></div><div class="text-right tabular-nums"><p x-text="formatNumber(m.required_qty)+' '+m.unit"></p><p class="text-xs" x-text="'Kurang '+formatNumber(m.deficit_qty)"></p></div></div></template></div>
<button class="mt-5 w-full rounded-lg bg-slatebrand py-3 font-semibold text-white">Simpan Pesanan</button>
</aside>
</form>
@endsection
