@props(['status'])

@php
    $normalized = strtolower(trim((string) $status));
    $styles = match (true) {
        in_array($normalized, ['active', 'successful', 'paid', 'verified', 'accepted', 'ready'], true) => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        in_array($normalized, ['failed', 'cancelled', 'canceled', 'suspended', 'overdue', 'unverified', 'disabled'], true) => 'bg-red-50 text-red-700 ring-red-600/20',
        in_array($normalized, ['partial', 'pending', 'processing', 'retry', 'past_due', 'past due'], true) => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        in_array($normalized, ['inactive', 'draft', 'open'], true) => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        default => 'bg-cyan-50 text-cyan-800 ring-cyan-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold capitalize ring-1 ring-inset {$styles}"]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
