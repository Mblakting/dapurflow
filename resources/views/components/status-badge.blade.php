@props(['status'])
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold '.config('dapurflow.status_colors.'.$status, 'bg-slate-100 text-slate-800')]) }}>
    {{ config('dapurflow.status_labels.'.$status, ucfirst($status)) }}
</span>
