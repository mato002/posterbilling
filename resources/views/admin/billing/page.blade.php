@extends('admin.billing.layout')

@section('title', $page['title'].' | Recurring Billing Engine')
@section('page_title', $page['title'])
@section('eyebrow', 'Universal Recurring Billing Engine')

@section('content')
@php
    $useLiveFilters = ! empty($filters) && isset($rows);
    $liveFilterPayload = $useLiveFilters
        ? array_merge($filterPayload ?? [], ['totalRowCount' => $rows->count()])
        : [];
@endphp
<div
    class="w-full max-w-full space-y-5 overflow-x-hidden sm:space-y-6"
    @if($useLiveFilters)
        x-data="billingAdminFilters(@js($liveFilterPayload))"
    @endif
>
    @if (session('billing_admin_status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-900" role="status">
            {{ session('billing_admin_status') }}
        </div>
    @endif
    <section class="max-w-full rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5 lg:p-6">
        <div class="flex min-w-0 flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0 max-w-3xl">
                <p class="text-sm font-medium text-cyan-700">Billing operations</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">{{ $page['title'] }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $page['description'] }}</p>
            </div>
            @if(! empty($actions))
                <div class="flex shrink-0 flex-wrap gap-2">
                    @foreach($actions as $action)
                        @if(is_array($action))
                            @if(($action['method'] ?? 'get') === 'post')
                                <form action="{{ $action['url'] ?? route('admin.billing.actions.run') }}" method="POST" class="inline">
                                    @csrf
                                    @foreach((array) ($action['payload'] ?? []) as $payloadKey => $payloadValue)
                                        <input type="hidden" name="{{ $payloadKey }}" value="{{ $payloadValue }}">
                                    @endforeach
                                    @if(empty(($action['payload'] ?? [])['action'] ?? null))
                                        <input type="hidden" name="action" value="{{ $action['action'] ?? $action['label'] }}">
                                    @endif
                                    <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:text-sm">{{ $action['label'] }}</button>
                                </form>
                            @else
                                <a href="{{ $action['url'] }}" class="inline-flex rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:text-sm">{{ $action['label'] }}</a>
                            @endif
                        @else
                            <form action="{{ route('admin.billing.actions.run') }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="action" value="{{ $action }}">
                                <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:text-sm">{{ $action }}</button>
                            </form>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if(! empty($pageTabs) && ! empty($tabRoute))
        <section class="max-w-full rounded-2xl bg-white p-2 shadow-sm ring-1 ring-slate-200 sm:p-3">
            <nav class="flex flex-wrap gap-2" aria-label="Page views">
                @foreach($pageTabs as $tab)
                    @php
                        $defaultView = $pageTabs[0]['view'] ?? 'all';
                        $isActive = ($activeView ?? $defaultView) === $tab['view'];
                        $tabUrl = $tab['view'] === $defaultView
                            ? route($tabRoute)
                            : route($tabRoute, ['view' => $tab['view']]);
                    @endphp
                    <a
                        href="{{ $tabUrl }}"
                        class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition {{ $isActive ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}"
                        @if($isActive) aria-current="page" @endif
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </nav>
        </section>
    @endif

    @if(! empty($summaryCards))
        <section class="grid max-w-full gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($summaryCards as $card)
                <x-admin.billing.kpi-card :label="$card[0]" :value="$card[1]" tone="slate" />
            @endforeach
        </section>
    @endif

    @if(! empty($formSections))
        <section class="grid max-w-full gap-5 xl:grid-cols-2">
            @foreach($formSections as $section)
                <div class="min-w-0 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
                    <h3 class="text-base font-semibold text-slate-950">{{ is_array($section) ? $section[0] : 'Configuration' }}</h3>
                    <div class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                        @foreach((array) $section as $field)
                            @continue($loop->first && count((array) $section) > 1 && str_contains($field, ' '))
                            <label class="block min-w-0">
                                <span class="text-sm font-medium text-slate-700">{{ $field }}</span>
                                <input type="text" class="mt-1 w-full min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 outline-none focus:border-cyan-500 focus:bg-white focus:ring-2 focus:ring-cyan-100" placeholder="Configure {{ strtolower($field) }}">
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    @if(! empty($filters))
        <section class="max-w-full rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5">
            <div class="grid max-w-full gap-3 md:grid-cols-2 xl:grid-cols-4">
                    @foreach($filters as $filter)
                        @if(($filter['type'] ?? '') === 'search')
                            <label class="md:col-span-2 xl:col-span-1">
                                <span class="sr-only">Search</span>
                                <input
                                    type="search"
                                    @if($useLiveFilters) x-model.debounce.200ms="search" @endif
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100"
                                    placeholder="{{ $filter['placeholder'] ?? 'Search records' }}"
                                    autocomplete="off"
                                >
                            </label>
                        @elseif(($filter['type'] ?? '') === 'select')
                            <label class="min-w-0">
                                <span class="sr-only">{{ $filter['label'] }}</span>
                                <select
                                    @if($useLiveFilters) x-model="selects['{{ $filter['name'] }}']" @endif
                                    class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100"
                                >
                                    <option value="">All {{ $filter['label'] }}</option>
                                    @foreach($filter['options'] ?? [] as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                    @endforeach
                </div>
            @if($useLiveFilters)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-500">
                    <span x-text="visibleRowCount === totalRowCount ? `Showing ${visibleRowCount} records` : `Showing ${visibleRowCount} of ${totalRowCount} records`"></span>
                    <button
                        type="button"
                        x-show="search !== '' || Object.values(selects).some(value => value !== '')"
                        x-cloak
                        @click="clearFilters()"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                    >
                        Clear filters
                    </button>
                </div>
            @endif
        </section>
    @endif

    @if(! empty($sections))
        <section class="grid max-w-full gap-5 xl:grid-cols-2">
            @foreach($sections as $section)
                <div class="min-w-0 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
                    <div class="flex min-w-0 items-center justify-between gap-4">
                        <h3 class="min-w-0 break-words text-base font-semibold text-slate-950">{{ $section }}</h3>
                        <span class="shrink-0 rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">Operational</span>
                    </div>
                    <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-sm text-slate-500 sm:p-8">
                        Real-time billing data will appear here as records are generated.
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    @if(isset($rows))
        <section class="max-w-full overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-base font-semibold text-slate-950">Records</h3>
                <p class="mt-1 text-sm text-slate-500">Showing query-safe billing data. Missing tables or empty datasets render professional empty states.</p>
            </div>
            @include('admin.billing.partials.data-table', [
                'rows' => $rows,
                'actions' => $actions,
                'showActions' => true,
                'emptyText' => $page['empty'] ?? 'No records found.',
                'liveFilter' => $useLiveFilters,
            ])
            @if($useLiveFilters)
                <div
                    x-show="visibleRowCount === 0 && totalRowCount > 0"
                    x-cloak
                    class="border-t border-slate-200 px-6 py-10 text-center text-sm text-slate-500"
                >
                    No records match your search or filters.
                </div>
            @elseif($rows->count())
                <div class="border-t border-slate-200 px-6 py-4 text-sm text-slate-500">
                    <span>Showing {{ $rows->count() }} records</span>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
