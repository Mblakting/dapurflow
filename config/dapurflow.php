<?php

return [
    'daily_capacity_portions' => 300,
    'order_transitions' => [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['prepping', 'cancelled'],
        'prepping' => ['quality_check', 'cancelled'],
        'quality_check' => ['ready'],
        'ready' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ],
    'status_labels' => [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'prepping' => 'Diproses',
        'quality_check' => 'Pemeriksaan Kualitas',
        'ready' => 'Siap',
        'delivered' => 'Terkirim',
        'cancelled' => 'Dibatalkan',
    ],
    'status_colors' => [
        'pending' => 'bg-amber-100 text-amber-800',
        'confirmed' => 'bg-slate-100 text-slate-800',
        'prepping' => 'bg-sky-100 text-sky-800',
        'quality_check' => 'bg-violet-100 text-violet-800',
        'ready' => 'bg-emerald-100 text-emerald-800',
        'delivered' => 'bg-emerald-100 text-emerald-800',
        'cancelled' => 'bg-red-100 text-red-800',
    ],
    'demo_mode' => env('DAPURFLOW_DEMO_MODE', false),
];
