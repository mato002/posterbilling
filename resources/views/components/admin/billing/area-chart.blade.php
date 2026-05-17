@props([
    'title',
    'subtitle' => null,
    'labels' => [],
    'series' => [],
    'color' => '#06b6d4',
    'format' => 'number',
    'currency' => 'KES',
])

@php
    $values = collect($series)->map(fn ($v) => (float) $v);
    $max = max(1, $values->max() ?: 1);
    $width = 100;
    $height = 48;
    $count = max(1, $values->count());
    $step = $count > 1 ? $width / ($count - 1) : $width;
    $linePoints = $values->values()->map(function ($value, $index) use ($step, $height, $max) {
        $x = round($index * $step, 2);
        $y = round($height - (($value / $max) * ($height - 4)) - 2, 2);

        return $x.','.$y;
    });
    $areaPoints = '0,'.$height.' '.$linePoints->implode(' ').' '.$width.','.$height;
    $line = $linePoints->implode(' ');
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-950">{{ $title }}</h3>
            @if($subtitle)
                <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
            @endif
        </div>
        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">6 mo</span>
    </div>
    <div class="mt-4">
        <svg viewBox="0 0 100 48" class="h-28 w-full" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="chart-fill-{{ md5($title) }}" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="{{ $color }}" stop-opacity="0.25" />
                    <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0" />
                </linearGradient>
            </defs>
            <polygon fill="url(#chart-fill-{{ md5($title) }})" points="{{ $areaPoints }}" />
            <polyline fill="none" stroke="{{ $color }}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $line }}" vector-effect="non-scaling-stroke" />
        </svg>
        @if(! empty($labels))
            <div class="mt-2 grid text-[10px] font-medium text-slate-400" style="grid-template-columns: repeat({{ count($labels) }}, minmax(0, 1fr));">
                @foreach($labels as $label)
                    <span class="truncate text-center">{{ $label }}</span>
                @endforeach
            </div>
        @endif
    </div>
</div>
