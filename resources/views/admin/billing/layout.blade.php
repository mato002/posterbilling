<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Recurring Billing Engine Admin')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .rb-table-container { width: 100%; overflow: auto; }
        .rb-table { width: 100%; min-width: 1000px; border-collapse: collapse; table-layout: fixed; }
        .rb-table th, .rb-table td { border: 1px solid #e2e8f0; }
        .rb-table th { position: relative; background: #f8fafc; }
        .rb-th-wrap { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; min-width: 110px; }
        .rb-resizer { width: 8px; cursor: col-resize; user-select: none; align-self: stretch; }
        .rb-resizer::after { content: ""; display: block; width: 2px; height: 100%; margin-left: 3px; background: #cbd5e1; }
        .rb-actions { position: relative; display: inline-block; }
        .rb-actions-menu { position: absolute; right: 0; top: calc(100% + 0.25rem); z-index: 20; min-width: 180px; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: #fff; box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1); }
        .rb-actions-menu form, .rb-actions-menu a { display: block; width: 100%; }
        .rb-actions-menu button, .rb-actions-menu a { text-align: left; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 600; color: #334155; }
        .rb-actions-menu button:hover, .rb-actions-menu a:hover { background: #f1f5f9; }
        .rb-actions details[open] > summary { background: #e2e8f0; }
    </style>
</head>
<body class="h-screen overflow-hidden bg-slate-100 text-slate-900">
@php
    $resolveRoute = function (array $names) {
        foreach ($names as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return ['name' => $name, 'url' => route($name)];
            }
        }
        return null;
    };

    $isAnyRoute = function (array $patterns) {
        foreach ($patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }
        return false;
    };

    $linkClass = fn ($active) => 'flex items-center rounded-lg px-3 py-2 text-sm font-medium transition ' . ($active ? 'bg-cyan-500 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white');
    $childClass = fn ($active) => 'block rounded-md px-3 py-2 text-sm transition ' . ($active ? 'bg-slate-800 text-cyan-200' : 'text-slate-400 hover:bg-white/10 hover:text-white');
@endphp
<div class="flex h-screen w-full overflow-hidden">
    <aside class="flex h-screen w-56 shrink-0 flex-col overflow-hidden bg-slate-950 text-white xl:w-64">
        <div class="shrink-0 border-b border-white/10 px-5 py-5">
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-cyan-300">Billing Engine</p>
            <h1 class="mt-2 text-xl font-bold tracking-tight">Admin Console</h1>
            <p class="mt-1 text-xs text-slate-400">Reusable recurring billing operations</p>
        </div>
        <nav class="min-h-0 flex-1 space-y-5 overflow-x-hidden overflow-y-scroll px-4 py-5">
            <div class="space-y-1">
                @php($dashboard = $resolveRoute(['admin.billing.dashboard']))
                @if($dashboard)
                    <a class="{{ $linkClass($isAnyRoute(['admin.billing.dashboard'])) }}" href="{{ $dashboard['url'] }}">Dashboard</a>
                @endif

                @php($customers = $resolveRoute(['admin.billing.customers.index']))
                @if($customers)
                    <a class="{{ $linkClass($isAnyRoute(['admin.billing.customers.*'])) }}" href="{{ $customers['url'] }}">Customers</a>
                @endif

                @php($plans = $resolveRoute(['admin.billing.plans.index']))
                @if($plans)
                    <a class="{{ $linkClass($isAnyRoute(['admin.billing.plans.*'])) }}" href="{{ $plans['url'] }}">Plans & Pricing</a>
                @endif

                @php($subscriptions = $resolveRoute(['admin.billing.subscriptions.index']))
                @if($subscriptions)
                    <a class="{{ $linkClass($isAnyRoute(['admin.billing.subscriptions.*'])) }}" href="{{ $subscriptions['url'] }}">Subscriptions</a>
                @endif

                @php($invoices = $resolveRoute(['admin.billing.invoices.index']))
                @if($invoices)
                    <a class="{{ $linkClass($isAnyRoute(['admin.billing.invoices.*'])) }}" href="{{ $invoices['url'] }}">Invoices</a>
                @endif
            </div>

            <details class="group" {{ $isAnyRoute(['admin.billing.payments.*']) ? 'open' : '' }}>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-white/10">Payments</summary>
                <div class="mt-2 space-y-1 pl-3">
                    @php($attempts = $resolveRoute(['admin.billing.payments.attempts']))
                    @if($attempts)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payments.attempts'])) }}" href="{{ $attempts['url'] }}">Payment Attempts</a>
                    @endif

                    @php($successful = $resolveRoute(['admin.billing.payments.successful']))
                    @if($successful)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payments.successful'])) }}" href="{{ $successful['url'] }}">Successful Payments</a>
                    @endif

                    @php($failed = $resolveRoute(['admin.billing.payments.failed']))
                    @if($failed)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payments.failed'])) }}" href="{{ $failed['url'] }}">Failed Payments</a>
                    @endif

                    @php($partial = $resolveRoute(['admin.billing.payments.partial']))
                    @if($partial)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payments.partial'])) }}" href="{{ $partial['url'] }}">Partial Payments</a>
                    @endif

                    @php($retryQueue = $resolveRoute(['admin.billing.payments.retry_queue']))
                    @if($retryQueue)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payments.retry_queue'])) }}" href="{{ $retryQueue['url'] }}">Retry Queue</a>
                    @endif
                </div>
            </details>

            <details class="group" {{ $isAnyRoute(['admin.billing.payment_methods.*', 'admin.billing.mandates.*']) ? 'open' : '' }}>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-white/10">Payment Methods</summary>
                <div class="mt-2 space-y-1 pl-3">
                    @php($savedCards = $resolveRoute(['admin.billing.payment_methods.index']))
                    @if($savedCards)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payment_methods.index'])) }}" href="{{ $savedCards['url'] }}">Saved Cards / Tokens</a>
                    @endif

                    @php($mandates = $resolveRoute(['admin.billing.mandates.index']))
                    @if($mandates)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.mandates.index'])) }}" href="{{ $mandates['url'] }}">Mandates / Authorizations</a>
                    @endif

                    @php($expiredCards = $resolveRoute(['admin.billing.payment_methods.expired']))
                    @if($expiredCards)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.payment_methods.expired'])) }}" href="{{ $expiredCards['url'] }}">Expired Cards</a>
                    @endif
                </div>
            </details>

            <details class="group" {{ $isAnyRoute(['admin.billing.collections.*']) ? 'open' : '' }}>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-white/10">Collections</summary>
                <div class="mt-2 space-y-1 pl-3">
                    @php($dueToday = $resolveRoute(['admin.billing.collections.due_today']))
                    @if($dueToday)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.collections.due_today'])) }}" href="{{ $dueToday['url'] }}">Due Today</a>
                    @endif

                    @php($overdue = $resolveRoute(['admin.billing.collections.overdue']))
                    @if($overdue)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.collections.overdue'])) }}" href="{{ $overdue['url'] }}">Overdue Invoices</a>
                    @endif

                    @php($suspended = $resolveRoute(['admin.billing.collections.suspended']))
                    @if($suspended)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.collections.suspended'])) }}" href="{{ $suspended['url'] }}">Suspended Accounts</a>
                    @endif

                    @php($recovered = $resolveRoute(['admin.billing.collections.recovered']))
                    @if($recovered)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.collections.recovered'])) }}" href="{{ $recovered['url'] }}">Recovered Payments</a>
                    @endif
                </div>
            </details>

            <details class="group" {{ $isAnyRoute(['admin.billing.integrations.*']) ? 'open' : '' }}>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-white/10">Integrations</summary>
                <div class="mt-2 space-y-1 pl-3">
                    @php($gateways = $resolveRoute(['admin.billing.integrations.gateways']))
                    @if($gateways)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.integrations.gateways'])) }}" href="{{ $gateways['url'] }}">Payment Gateways</a>
                    @endif

                    @php($webhooks = $resolveRoute(['admin.billing.integrations.webhooks']))
                    @if($webhooks)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.integrations.webhooks'])) }}" href="{{ $webhooks['url'] }}">Webhooks</a>
                    @endif

                    @php($apiKeys = $resolveRoute(['admin.billing.integrations.api_keys']))
                    @if($apiKeys)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.integrations.api_keys'])) }}" href="{{ $apiKeys['url'] }}">API Keys</a>
                    @endif
                </div>
            </details>

            <details class="group" {{ $isAnyRoute(['admin.billing.reports.*']) ? 'open' : '' }}>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-white/10">Reports</summary>
                <div class="mt-2 space-y-1 pl-3">
                    @php($revenueReport = $resolveRoute(['admin.billing.reports.revenue']))
                    @if($revenueReport)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.reports.revenue'])) }}" href="{{ $revenueReport['url'] }}">Revenue Report</a>
                    @endif

                    @php($mrrArr = $resolveRoute(['admin.billing.reports.recurring_revenue']))
                    @if($mrrArr)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.reports.recurring_revenue'])) }}" href="{{ $mrrArr['url'] }}">MRR / ARR</a>
                    @endif

                    @php($failedPaymentsReport = $resolveRoute(['admin.billing.reports.failed_payments']))
                    @if($failedPaymentsReport)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.reports.failed_payments'])) }}" href="{{ $failedPaymentsReport['url'] }}">Failed Payment Report</a>
                    @endif

                    @php($churnReport = $resolveRoute(['admin.billing.reports.churn']))
                    @if($churnReport)
                        <a class="{{ $childClass($isAnyRoute(['admin.billing.reports.churn'])) }}" href="{{ $churnReport['url'] }}">Churn Report</a>
                    @endif
                </div>
            </details>

            @php($settings = $resolveRoute(['admin.billing.settings']))
            @if($settings)
                <a class="{{ $linkClass($isAnyRoute(['admin.billing.settings'])) }}" href="{{ $settings['url'] }}">Settings</a>
            @endif
        </nav>
    </aside>

    <div class="flex h-screen min-w-0 flex-1 flex-col overflow-hidden">
        <header class="shrink-0 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
            <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">@yield('eyebrow', 'Recurring Billing Engine')</p>
                    <h2 class="truncate text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">@yield('page_title', 'Dashboard')</h2>
                </div>
            </div>
        </header>
        <main class="min-h-0 min-w-0 flex-1 overflow-x-hidden overflow-y-scroll p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>
        <footer class="shrink-0 border-t border-slate-200 bg-white px-4 py-4 text-sm text-slate-500 sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} Recurring Billing Engine. Built for subscriptions, installments, collections, and recurring revenue.</p>
        </footer>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-resizable-table').forEach(function (table, tableIndex) {
            const tableKey = table.dataset.tableKey || ('rb-table-' + tableIndex);
            table.dataset.tableKey = tableKey;

            table.querySelectorAll('th[data-resizable="true"]').forEach(function (th, colIndex) {
                const resizer = th.querySelector('.rb-resizer');
                if (!resizer) return;

                const widthStorageKey = tableKey + '-col-' + colIndex;
                const savedWidth = localStorage.getItem(widthStorageKey);
                if (savedWidth) {
                    th.style.width = savedWidth + 'px';
                }

                let startX = 0;
                let startWidth = 0;
                const onMove = function (event) {
                    const nextWidth = Math.max(110, startWidth + (event.clientX - startX));
                    th.style.width = nextWidth + 'px';
                };
                const onUp = function () {
                    localStorage.setItem(widthStorageKey, Math.round(th.getBoundingClientRect().width));
                    document.removeEventListener('mousemove', onMove);
                    document.removeEventListener('mouseup', onUp);
                };
                resizer.addEventListener('mousedown', function (event) {
                    startX = event.clientX;
                    startWidth = th.getBoundingClientRect().width;
                    document.addEventListener('mousemove', onMove);
                    document.addEventListener('mouseup', onUp);
                    event.preventDefault();
                });
            });
        });

        const actionDetails = Array.from(document.querySelectorAll('.rb-actions details'));
        actionDetails.forEach(function (detailsEl) {
            detailsEl.addEventListener('toggle', function () {
                if (!detailsEl.open) return;
                actionDetails.forEach(function (other) {
                    if (other !== detailsEl) {
                        other.open = false;
                    }
                });
            });
        });

        document.addEventListener('click', function (event) {
            actionDetails.forEach(function (detailsEl) {
                if (!detailsEl.contains(event.target)) {
                    detailsEl.open = false;
                }
            });
        });
    });
</script>
</body>
</html>
