@extends('layouts.app')
@section('title',$menuItem->name)
@section('content')
<div class="rounded-xl border bg-white p-6"><h2 class="text-2xl font-bold">{{$menuItem->name}}</h2>@if(auth()->user()->role==='admin')<div class="mt-4 grid gap-4 sm:grid-cols-3"><x-kpi-card label="HPP/Porsi" :value="'Rp '.number_format((float)$hpp,2,',','.')" color="red"/><x-kpi-card label="Laba/Porsi" :value="'Rp '.number_format((float)$margin,2,',','.')" color="emerald"/><x-kpi-card label="Margin" :value="$marginPct.'%'" color="sky"/></div>@endif</div>
<section class="mt-6 rounded-xl border bg-white p-6"><h3 class="font-bold">Komposisi Resep</h3><div class="mt-4 divide-y">@foreach($menuItem->recipeIngredients as $recipe)<div class="flex justify-between py-3"><span>{{$recipe->ingredient->name}}</span><span class="tabular-nums">{{number_format((float)$recipe->qty_per_portion,3)}} {{$recipe->ingredient->unit}}</span></div>@endforeach</div></section>@endsection
