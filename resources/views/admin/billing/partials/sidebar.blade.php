@php
    $navIcon = fn (string $path) => '<svg class="h-4 w-4 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="'.$path.'"/></svg>';
    $linkClass = fn ($active) => 'group flex items-center gap-2.5 rounded-md px-2.5 py-2 text-[13px] font-medium transition '.($active
        ? 'bg-cyan-500/15 text-cyan-200 ring-1 ring-cyan-400/30'
        : 'text-slate-400 hover:bg-white/5 hover:text-white');
    $sectionLabel = fn (string $label) => '<p class="mb-1.5 mt-4 first:mt-0 px-2 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">'.$label.'</p>';
@endphp

<aside
    id="admin-billing-sidebar"
    class="rb-sidebar fixed inset-y-0 left-0 z-40 flex h-screen w-[min(88vw,15.5rem)] -translate-x-full flex-col overflow-hidden border-r border-slate-800/80 bg-[#0b1220] text-white shadow-2xl transition-transform duration-200 ease-out lg:static lg:z-auto lg:w-[15.5rem] lg:translate-x-0 lg:shadow-none"
    :class="sidebarOpen && 'translate-x-0'"
>
    <div class="relative shrink-0 border-b border-white/10 px-3 py-3.5">
        <button type="button" @click="sidebarOpen = false" class="absolute right-2 top-2 rounded-md p-1.5 text-slate-500 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close menu">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-cyan-400 to-cyan-600 text-xs font-black text-slate-950">BE</span>
            <div class="min-w-0 pr-6">
                <p class="truncate text-sm font-bold tracking-tight">Billing Engine</p>
                <p class="truncate text-[10px] text-slate-500">Operations Console</p>
            </div>
        </div>
    </div>

    <nav class="rb-scrollbar min-h-0 flex-1 overflow-y-auto px-2 py-3" @click="if ($event.target.closest('a')) sidebarOpen = false">
        {!! $sectionLabel('Overview') !!}
        @php($dashboard = $resolveRoute(['admin.billing.dashboard']))
        @if($dashboard)
            <a class="{{ $linkClass($isAnyRoute(['admin.billing.dashboard'])) }}" href="{{ $dashboard['url'] }}">
                {!! $navIcon('M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6') !!}
                <span>Dashboard</span>
            </a>
        @endif

        {!! $sectionLabel('Billing') !!}
        @foreach([
            ['admin.billing.customers.index', 'admin.billing.customers.*', 'Customers', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0'],
            ['admin.billing.plans.index', 'admin.billing.plans.*', 'Plans & Pricing', 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
            ['admin.billing.subscriptions.index', 'admin.billing.subscriptions.*', 'Subscriptions', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            ['admin.billing.invoices.index', 'admin.billing.invoices.*', 'Invoices', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['admin.billing.payments.index', 'admin.billing.payments.*', 'Payments', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
            ['admin.billing.payment_methods.index', 'admin.billing.payment_methods.*', 'Payment Methods', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
            ['admin.billing.collections.index', 'admin.billing.collections.*', 'Collections', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ] as [$route, $pattern, $label, $icon])
            @php($item = $resolveRoute([$route]))
            @if($item)
                <a class="{{ $linkClass($isAnyRoute([$pattern])) }}" href="{{ $item['url'] }}">{!! $navIcon($icon) !!}<span>{{ $label }}</span></a>
            @endif
        @endforeach

        {!! $sectionLabel('Insights') !!}
        @foreach([
            ['admin.billing.reports.index', 'admin.billing.reports.*', 'Reports', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ['admin.billing.integrations.index', 'admin.billing.integrations.*', 'Integrations', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z'],
        ] as [$route, $pattern, $label, $icon])
            @php($item = $resolveRoute([$route]))
            @if($item)
                <a class="{{ $linkClass($isAnyRoute([$pattern])) }}" href="{{ $item['url'] }}">{!! $navIcon($icon) !!}<span>{{ $label }}</span></a>
            @endif
        @endforeach

        {!! $sectionLabel('Settings') !!}
        @php($settings = $resolveRoute(['admin.billing.settings']))
        @if($settings)
            <a class="{{ $linkClass($isAnyRoute(['admin.billing.settings'])) }}" href="{{ $settings['url'] }}">
                {!! $navIcon('M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z') !!}
                <span>Billing Rules</span>
            </a>
        @endif
    </nav>

    <div class="shrink-0 border-t border-white/10 px-3 py-3 text-[10px] text-slate-500">
        <div class="flex items-center justify-between gap-2">
            <span class="font-semibold uppercase tracking-wider">{{ app()->environment() }}</span>
            <span class="inline-flex items-center gap-1 text-emerald-400">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Live
            </span>
        </div>
        <p class="mt-1">Billing Engine v1.0</p>
    </div>
</aside>
