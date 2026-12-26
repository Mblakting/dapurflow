@props(['type' => 'success'])
@php
$colors = [
    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'error' => 'border-red-200 bg-red-50 text-red-800',
    'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
];
@endphp
@if($slot->isNotEmpty())
<div {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.$colors[$type]]) }} role="alert">
    {{ $slot }}
</div>
@endif
