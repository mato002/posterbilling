@props([
    'points' => [],
    'color' => '#06b6d4',
    'class' => 'h-8 w-16',
])

@php
    $values = collect($points)->map(fn ($v) => (float) $v);
    if ($values->isEmpty()) {
        $values = collect([0, 0]);
    }
    $max = max(1, $values->max());
    $min = $values->min();
    $range = max(0.0001, $max - $min);
    $width = 64;
    $height = 24;
    $step = $values->count() > 1 ? $width / ($values->count() - 1) : $width;
    $coords = $values->values()->map(function ($value, $index) use ($step, $height, $min, $range) {
        $x = round($index * $step, 2);
        $y = round($height - ((($value - $min) / $range) * ($height - 2)) - 1, 2);

        return $x.','.$y;
    })->implode(' ');
@endphp

<svg {{ $attributes->merge(['class' => $class, 'viewBox' => '0 0 64 24', 'aria-hidden' => 'true']) }}>
    <polyline fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" points="{{ $coords }}" />
</svg>
