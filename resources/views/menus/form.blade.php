@extends('layouts.app')
@section('title',isset($menuItem)?'Edit Menu':'Tambah Menu')
@section('content')
@php
$ingredientData=$ingredients->map(fn($i)=>['id'=>$i->id,'name'=>$i->name,'unit'=>$i->unit,'unit_cost'=>(float)$i->unit_cost])->values();
$existing=(isset($menuItem)?$menuItem->recipeIngredients->map(fn($r)=>['ingredient_id'=>$r->ingredient_id,'qty_per_portion'=>(float)$r->qty_per_portion])->values():collect([]))->toArray();
@endphp
<form method="POST" action="{{isset($menuItem)?route('menus.update',$menuItem):route('menus.store')}}" x-data='{
 sellingPrice: {{json_encode((float)(old("selling_price",$menuItem->selling_price??0)))}},
 ingredients: @json($ingredientData),
 recipes: @json($existing),
 get hpp(){let s=0;for(const r of this.recipes){const i=this.ingredients.find(x=>x.id==r.ingredient_id);if(i)s+=Number(r.qty_per_portion||0)*Number(i.unit_cost)}return s},
 get profit(){return Number(this.sellingPrice)-this.hpp},
 get margin(){return Number(this.sellingPrice)>0?this.profit/Number(this.sellingPrice)*100:0},
 add(){this.recipes.push({ingredient_id:"",qty_per_portion:0})},
 unit(id){const i=this.ingredients.find(x=>x.id==id);return i?i.unit:""},
 cost(id){const i=this.ingredients.find(x=>x.id==id);return i?i.unit_cost:0}
}' class="grid gap-6 lg:grid-cols-3">
@csrf @if(isset($menuItem))@method('PUT')@endif
<div class="space-y-4 rounded-xl border bg-white p-6 lg:col-span-2">
<div class="grid gap-4 sm:grid-cols-2"><label>Kode<input name="code" value="{{old('code',$menuItem->code??'')}}" class="mt-1 w-full rounded border px-3 py-2" required></label><label>Nama<input name="name" value="{{old('name',$menuItem->name??'')}}" class="mt-1 w-full rounded border px-3 py-2" required></label><label>Kategori<select name="category" class="mt-1 w-full rounded border px-3 py-2">@foreach(['nasi_kotak','snack_box','prasmanan','tumpeng','minuman'] as $c)<option value="{{$c}}" @selected(old('category',$menuItem->category??'')==$c)>{{$c}}</option>@endforeach</select></label><label>Harga Jual<input x-model.number="sellingPrice" name="selling_price" type="number" step="0.01" value="{{old('selling_price',$menuItem->selling_price??'')}}" class="mt-1 w-full rounded border px-3 py-2" required></label><label>Min. Porsi<input name="min_order_qty" type="number" value="{{old('min_order_qty',$menuItem->min_order_qty??10)}}" class="mt-1 w-full rounded border px-3 py-2" required></label><label>Lead Time (Jam)<input name="prep_lead_hours" type="number" value="{{old('prep_lead_hours',$menuItem->prep_lead_hours??24)}}" class="mt-1 w-full rounded border px-3 py-2" required></label></div>
<div class="mt-6"><div class="mb-3 flex justify-between"><h3 class="font-bold">Builder Resep</h3><button type="button" @click="add()" class="rounded bg-saffron px-3 py-1 text-sm text-white">Tambah Bahan</button></div><template x-if="recipes.length===0"><p class="text-sm text-slate-500">Belum ada bahan resep.</p></template><div class="space-y-2"><template x-for="(recipe,index) in recipes" :key="index"><div class="grid items-end gap-2 rounded border p-3 sm:grid-cols-12"><label class="sm:col-span-6">Bahan<select :name="`recipes[${index}][ingredient_id]`" x-model="recipe.ingredient_id" class="mt-1 w-full rounded border px-2 py-2"><option value="">Pilih bahan</option><template x-for="i in ingredients" :key="i.id"><option :value="i.id" x-text="i.name"></option></template></select></label><label class="sm:col-span-3">Qty/Porti<input :name="`recipes[${index}][qty_per_portion]`" x-model.number="recipe.qty_per_portion" type="number" step="0.001" class="mt-1 w-full rounded border px-2 py-2"></label><div class="sm:col-span-2 text-xs"><p x-text="unit(recipe.ingredient_id)"></p><p x-text="'Rp '+cost(recipe.ingredient_id)"></p></div><button type="button" @click="recipes.splice(index,1)" class="text-red-600">Hapus</button></div></template></div></div>
</div>
<aside class="h-fit rounded-xl border bg-white p-6 lg:sticky lg:top-24"><h3 class="font-bold">Live Preview</h3><div class="mt-4 space-y-3"><p>HPP/Porsi <strong class="float-right tabular-nums" x-text="'Rp '+hpp.toFixed(2)"></strong></p><p>Laba/Porsi <strong class="float-right tabular-nums" x-text="'Rp '+profit.toFixed(2)"></strong></p><p>Margin <strong class="float-right tabular-nums" x-text="margin.toFixed(2)+'%'"></strong></p></div><button class="mt-6 w-full rounded-lg bg-saffron py-3 font-semibold text-white">Simpan Menu</button>@if($errors->any())<x-flash-alert type="error" class="mt-4">{{$errors->first()}}</x-flash-alert>@endif</aside>
</form>
@endsection
