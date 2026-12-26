@props(['label', 'value', 'subtext' => '', 'color' => 'amber'])
@php
$colors = [
    'amber' => 'border-l-amber-600',
    'emerald' => 'border-l-emerald-600',
    'sky' => 'border-l-sky-600',
    'red' => 'border-l-red-600',
];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 border-l-4 bg-white p-5 shadow-sm '.$colors[$color]]) }}>
    <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
    <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ $value }}</p>
    @if($subtext)
        <p class="mt-1 text-xs text-slate-500">{{ $subtext }}</p>
    @endif
</div>
