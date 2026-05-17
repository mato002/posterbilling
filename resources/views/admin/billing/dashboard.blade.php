@extends('admin.billing.layout')

@section('title', 'Operations Dashboard | Billing Engine')
@section('page_title', 'Operations Dashboard')
@section('eyebrow', 'Financial Control Center')

@section('content')
<div class="mx-auto max-w-[1600px] space-y-5">
    @if (session('billing_admin_status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">
            {{ session('billing_admin_status') }}
        </div>
    @endif

    {{-- KPI row --}}
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-8">
        @foreach($metrics as $metric)
            <x-admin.billing.kpi-card
                :label="$metric['label']"
                :value="$metric['value']"
                :trend="$metric['trend'] ?? null"
                :tone="$metric['tone'] ?? 'cyan'"
                :series="$metric['series'] ?? []"
            />
        @endforeach
    </section>

    <div class="grid gap-5 xl:grid-cols-12">
        {{-- Left column: charts + operations --}}
        <div class="space-y-5 xl:col-span-8">
            <section class="grid gap-4 lg:grid-cols-2">
                <x-admin.billing.area-chart
                    title="MRR trend"
                    subtitle="Active subscription revenue"
                    :labels="$chartLabels"
                    :series="$mrrTrend"
                    color="#10b981"
                />
                <x-admin.billing.area-chart
                    title="Collections"
                    subtitle="Successful payment volume"
                    :labels="$chartLabels"
                    :series="$collectionsTrend"
                    color="#06b6d4"
                />
                <x-admin.billing.area-chart
                    title="Failed payments"
                    subtitle="Attempt failures by month"
                    :labels="$chartLabels"
                    :series="$failedTrend"
                    color="#ef4444"
                />
                <x-admin.billing.area-chart
                    title="Subscription growth"
                    subtitle="Active subscriptions over time"
                    :labels="$chartLabels"
                    :series="$subscriptionGrowth"
                    color="#6366f1"
                />
            </section>

            {{-- Billing Operations Panel --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-950">Billing Operations Panel</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Run cycles, retries, and revenue exports from one control surface.</p>
                    </div>
                    <span class="rounded-full bg-cyan-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-cyan-800 ring-1 ring-cyan-600/20">Live</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        ['Run Billing Cycle', 'run_billing', 'Process all due subscriptions', 'cyan', 'M13 10V3L4 14h7v7l9-11h-7z'],
                        ['Retry Failures', 'run_partial_retries', 'Re-attempt partial balances', 'amber', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                        ['Revenue Report', null, 'Open revenue analytics', 'emerald', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                    ] as [$label, $action, $desc, $tone, $icon])
                        @if($action)
                            <form action="{{ route('admin.billing.actions.run') }}" method="POST" class="group">
                                @csrf
                                <input type="hidden" name="action" value="{{ $action }}">
                                <button type="submit" class="flex w-full flex-col rounded-lg border border-slate-200 bg-slate-50/50 p-3 text-left transition hover:border-cyan-300 hover:bg-white hover:shadow-md">
                                    <span class="mb-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white text-cyan-600 ring-1 ring-slate-200">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                    </span>
                                    <span class="text-sm font-semibold text-slate-900">{{ $label }}</span>
                                    <span class="mt-0.5 text-xs text-slate-500">{{ $desc }}</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('admin.billing.reports.index') }}" class="group flex flex-col rounded-lg border border-slate-200 bg-slate-50/50 p-3 transition hover:border-emerald-300 hover:bg-white hover:shadow-md">
                                <span class="mb-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white text-emerald-600 ring-1 ring-slate-200">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                </span>
                                <span class="text-sm font-semibold text-slate-900">{{ $label }}</span>
                                <span class="mt-0.5 text-xs text-slate-500">{{ $desc }}</span>
                            </a>
                        @endif
                    @endforeach
                    <a href="{{ route('admin.billing.collections.index', ['view' => 'due']) }}" class="flex flex-col rounded-lg border border-dashed border-slate-300 p-3 text-left transition hover:border-cyan-400 hover:bg-cyan-50/30">
                        <span class="text-sm font-semibold text-slate-900">Process Collections</span>
                        <span class="mt-0.5 text-xs text-slate-500">View due-today queue</span>
                    </a>
                    <a href="{{ route('admin.billing.settings') }}" class="flex flex-col rounded-lg border border-dashed border-slate-300 p-3 text-left transition hover:border-slate-400 hover:bg-slate-50">
                        <span class="text-sm font-semibold text-slate-900">Billing Rules</span>
                        <span class="mt-0.5 text-xs text-slate-500">Partial recovery & retries</span>
                    </a>
                </div>
            </section>

            {{-- Recent invoices --}}
            <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 sm:px-5">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-950">Recent invoices</h2>
                        <p class="text-xs text-slate-500">Latest billing documents across subscriptions</p>
                    </div>
                    <a href="{{ route('admin.billing.invoices.index') }}" class="text-xs font-semibold text-cyan-700 hover:text-cyan-800">View all</a>
                </div>
                @if($recentInvoices->count())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left text-sm">
                            <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Invoice</th>
                                    <th class="px-4 py-2.5">Customer</th>
                                    <th class="px-4 py-2.5">Amount</th>
                                    <th class="px-4 py-2.5">Balance</th>
                                    <th class="px-4 py-2.5">Due</th>
                                    <th class="px-4 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($recentInvoices as $invoice)
                                    <tr
                                        class="rb-table-row-link cursor-pointer transition hover:bg-cyan-50/60"
                                        data-href="{{ $invoice['url'] }}"
                                        tabindex="0"
                                        role="link"
                                        aria-label="View invoice {{ $invoice['number'] }}"
                                    >
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $invoice['number'] }}</td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $invoice['customer'] }}</td>
                                        <td class="px-4 py-2.5 text-slate-700">{{ $invoice['amount'] }}</td>
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $invoice['balance'] }}</td>
                                        <td class="px-4 py-2.5 text-slate-500">{{ $invoice['due'] }}</td>
                                        <td class="px-4 py-2.5">
                                            <x-admin.billing.status-pill :status="$invoice['status']" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No invoices yet. Billing runs will generate documents here.</p>
                @endif
            </section>
        </div>

        {{-- Right column: queues & feed --}}
        <aside class="space-y-5 xl:col-span-4">
            {{-- Retry pipeline --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-950">Retry pipeline</h2>
                <ul class="mt-3 space-y-2">
                    @foreach($retryPipeline as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/80 px-3 py-2.5 text-sm transition hover:border-cyan-200 hover:bg-white">
                                <span class="font-medium text-slate-700">{{ $item['label'] }}</span>
                                <span class="rounded-full bg-slate-900 px-2 py-0.5 text-xs font-bold text-white">{{ $item['count'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Failed payment queue --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-950">Failed payment queue</h2>
                    <a href="{{ route('admin.billing.payments.failed') }}" class="text-xs font-semibold text-cyan-700">View all</a>
                </div>
                @if($failedQueue->count())
                    <ul class="mt-3 space-y-2">
                        @foreach($failedQueue as $item)
                            <li class="rounded-lg border border-red-100 bg-red-50/40 px-3 py-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $item['customer'] }}</p>
                                        <p class="text-xs text-slate-500">{{ $item['invoice'] }} · {{ $item['amount'] }}</p>
                                        <p class="mt-1 text-xs text-red-700">{{ $item['reason'] }}</p>
                                    </div>
                                    <span class="shrink-0 text-[10px] text-slate-400">{{ $item['when'] }}</span>
                                </div>
                                @if($item['invoice_id'])
                                    <form action="{{ route('admin.billing.actions.run') }}" method="POST" class="mt-2">
                                        @csrf
                                        <input type="hidden" name="action" value="retry_payment">
                                        <input type="hidden" name="invoice_id" value="{{ $item['invoice_id'] }}">
                                        <button type="submit" class="text-xs font-semibold text-cyan-700 hover:text-cyan-800">Retry now</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 rounded-lg border border-dashed border-slate-200 bg-slate-50 py-6 text-center text-xs text-slate-500">No failed payments in queue.</p>
                @endif
            </section>

            {{-- Billing alerts --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-950">Billing alerts</h2>
                <ul class="mt-3 space-y-2">
                    @forelse($billingAlerts as $alert)
                        <li>
                            <a href="{{ $alert['url'] }}" @class([
                                'block rounded-lg border px-3 py-2.5 transition hover:shadow-sm',
                                'border-red-200 bg-red-50/50' => ($alert['tone'] ?? '') === 'red',
                                'border-amber-200 bg-amber-50/50' => ($alert['tone'] ?? '') === 'amber',
                                'border-cyan-200 bg-cyan-50/50' => ($alert['tone'] ?? '') === 'cyan',
                                'border-slate-200 bg-slate-50/50' => ($alert['tone'] ?? '') === 'slate',
                            ])>
                                <p class="text-sm font-semibold text-slate-900">{{ $alert['title'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $alert['body'] }}</p>
                            </a>
                        </li>
                    @empty
                        <li class="rounded-lg border border-dashed border-slate-200 py-6 text-center text-xs text-slate-500">All systems nominal.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Activity feed --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-950">Payment activity</h2>
                <ul class="mt-3 space-y-0 divide-y divide-slate-100">
                    @forelse($activityFeed as $event)
                        <li class="flex gap-3 py-2.5">
                            <span @class([
                                'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                                'bg-emerald-500' => ($event['tone'] ?? '') === 'emerald',
                                'bg-red-500' => ($event['tone'] ?? '') === 'red',
                                'bg-slate-400' => ($event['tone'] ?? '') === 'slate',
                            ])></span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800">{{ $event['title'] }}</p>
                                <p class="text-xs text-slate-500">{{ $event['meta'] }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-xs text-slate-500">No payment events recorded yet.</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>
</div>
@endsection
