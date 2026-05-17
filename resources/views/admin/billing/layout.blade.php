<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Recurring Billing Engine Admin')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .rb-table-container { width: 100%; overflow: auto; }
        .rb-table { width: 100%; min-width: 640px; border-collapse: collapse; table-layout: fixed; }
        @media (min-width: 1024px) { .rb-table { min-width: 1000px; } }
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
        .rb-scrollbar::-webkit-scrollbar { width: 5px; }
        .rb-scrollbar::-webkit-scrollbar-thumb { background: rgb(100 116 139 / 0.45); border-radius: 999px; }
        .rb-table tbody tr.rb-table-row-link:focus-visible { outline: 2px solid #06b6d4; outline-offset: -2px; }
    </style>
</head>
<body
    class="rb-workspace h-screen overflow-hidden bg-[#eef2f7] text-slate-900 antialiased"
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
>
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

    $authUser = Auth::user();
    $profileInitials = $authUser
        ? strtoupper(collect(preg_split('/\s+/', trim((string) $authUser->name)))->filter()->take(2)->map(fn (string $part) => mb_substr($part, 0, 1))->implode(''))
        : '';

    $operationalStatus = $operationalStatus ?? [
        'gateway' => ucfirst((string) config('billing.active_gateway', 'demo')),
        'mode' => ucfirst((string) config('billing.gateway_mode', 'demo')),
        'next_run' => 'Daily · '.now()->addDay()->startOfDay()->format('M d, H:i'),
        'processing' => 'Ready',
    ];
    $billingAlerts = $billingAlerts ?? collect();
@endphp

<div
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-slate-950/70 lg:hidden"
    x-cloak
    aria-hidden="true"
></div>

<div class="flex h-screen w-full overflow-hidden">
    @include('admin.billing.partials.sidebar')

    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
        @include('admin.billing.partials.topbar')

        <main class="rb-scrollbar min-h-0 flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-5 lg:p-6">
            @yield('content')
        </main>

        <footer class="shrink-0 border-t border-slate-200/80 bg-white/90 px-4 py-2.5 text-[11px] text-slate-500 sm:px-6">
            <p class="flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} Recurring Billing Engine</span>
                <span class="text-slate-400">Financial operations · Subscriptions · Collections · Recovery</span>
            </p>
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
                if (savedWidth) th.style.width = savedWidth + 'px';
                let startX = 0, startWidth = 0;
                const onMove = function (event) {
                    th.style.width = Math.max(110, startWidth + (event.clientX - startX)) + 'px';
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
                actionDetails.forEach(function (other) { if (other !== detailsEl) other.open = false; });
            });
        });
        document.addEventListener('click', function (event) {
            actionDetails.forEach(function (detailsEl) {
                if (!detailsEl.contains(event.target)) detailsEl.open = false;
            });
        });

        document.querySelectorAll('tr.rb-table-row-link[data-href]').forEach(function (row) {
            const navigate = function () {
                const href = row.getAttribute('data-href');
                if (href) window.location.href = href;
            };
            row.addEventListener('click', function (event) {
                if (event.target.closest('[data-ignore-row-nav], .rb-actions, a, button, input, select, textarea, summary, label')) {
                    return;
                }
                navigate();
            });
            row.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                if (event.target.closest('[data-ignore-row-nav], .rb-actions')) return;
                event.preventDefault();
                navigate();
            });
        });
    });
</script>
</body>
</html>
