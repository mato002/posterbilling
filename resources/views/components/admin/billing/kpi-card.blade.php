@props([
    'label',
    'value',
    'trend' => null,
    'tone' => 'cyan',
    'series' => [],
])

@php
    $toneMap = [
        'cyan' => ['ring' => 'ring-cyan-500/20', 'bg' => 'bg-cyan-500/10', 'text' => 'text-cyan-700', 'spark' => '#06b6d4'],
        'emerald' => ['ring' => 'ring-emerald-500/20', 'bg' => 'bg-emerald-500/10', 'text' => 'text-emerald-700', 'spark' => '#10b981'],
        'amber' => ['ring' => 'ring-amber-500/20', 'bg' => 'bg-amber-500/10', 'text' => 'text-amber-700', 'spark' => '#f59e0b'],
        'red' => ['ring' => 'ring-red-500/20', 'bg' => 'bg-red-500/10', 'text' => 'text-red-700', 'spark' => '#ef4444'],
        'slate' => ['ring' => 'ring-slate-500/15', 'bg' => 'bg-slate-500/10', 'text' => 'text-slate-600', 'spark' => '#64748b'],
    ];
    $t = $toneMap[$tone] ?? $toneMap['cyan'];
    $trendUp = $trend && str_starts_with((string) $trend, '+');
    $trendDown = $trend && str_starts_with((string) $trend, '-');
@endphp

<div {{ $attributes->merge(['class' => 'group relative overflow-hidden rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-slate-300 hover:shadow-md']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
            <p class="mt-1.5 truncate text-2xl font-bold tracking-tight text-slate-950">{{ $value }}</p>
            @if($trend)
                <p @class([
                    'mt-1 inline-flex items-center gap-1 text-xs font-semibold',
                    'text-emerald-600' => $trendUp,
                    'text-red-600' => $trendDown,
                    'text-slate-500' => ! $trendUp && ! $trendDown,
                ])>
                    <span>{{ $trend }}</span>
                    <span class="font-normal text-slate-400">vs prior period</span>
                </p>
            @endif
        </div>
        @if(! empty($series))
            <div @class(['flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ring-1', $t['ring'], $t['bg']])>
                <x-admin.billing.sparkline :points="$series" :color="$t['spark']" class="h-6 w-8" />
            </div>
        @endif
    </div>
</div>
