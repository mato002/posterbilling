<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page_title', 'Checkout') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f6f9] text-slate-900 antialiased">
    @php($isAdmin = request()->routeIs('admin.billing.*'))
    <header class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto flex max-w-[1100px] flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <a href="{{ route('billing.subscribe') }}" class="group flex items-center gap-2.5 no-underline">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-slate-800 to-slate-950 text-sm font-bold tracking-tight text-white shadow-sm ring-1 ring-slate-700/30">
                    {{ \Illuminate\Support\Str::substr((string) config('app.name'), 0, 1) }}
                </span>
                <span class="text-[15px] font-semibold tracking-tight text-slate-900 group-hover:text-slate-700">{{ config('app.name') }}</span>
            </a>
            <nav class="flex flex-wrap items-center gap-6 text-[13px] font-semibold">
                <a href="{{ route('billing.subscribe') }}" class="text-slate-600 transition hover:text-slate-900">Subscribe</a>
                @auth
                    <a href="{{ route('admin.billing.dashboard') }}" class="text-slate-600 transition hover:text-slate-900">Admin</a>
                @else
                    <a href="{{ route('login') }}" class="text-slate-600 transition hover:text-slate-900">Staff Login</a>
                @endauth
            </nav>
        </div>
    </header>

    @if($isAdmin)
        <div class="mx-auto flex min-h-[calc(100vh-3.5rem)] max-w-6xl flex-col md:grid md:grid-cols-[220px_1fr] md:gap-0">
            <aside class="border-b border-slate-200 bg-slate-900 px-3 py-4 text-slate-200 md:border-b-0 md:border-r md:border-slate-200">
                <p class="mb-3 px-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Billing admin</p>
                <nav class="flex flex-row flex-wrap gap-1 md:flex-col">
                    <a href="{{ route('admin.billing.dashboard') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Dashboard</a>
                    <a href="{{ route('admin.billing.plans.index') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Plans</a>
                    <a href="{{ route('admin.billing.subscriptions.index') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Subscriptions</a>
                    <a href="{{ route('admin.billing.invoices.index') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Invoices</a>
                    <a href="{{ route('admin.billing.payments.index') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Payments</a>
                </nav>
            </aside>
            <div class="min-w-0 flex-1 px-4 py-6 sm:px-6">
                <main class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    @yield('content')
                </main>
                <p class="mt-6 text-center text-xs text-slate-500">Recurring billing admin</p>
            </div>
        </div>
    @else
        <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:py-12">
            <main class="w-full">
                @yield('content')
            </main>
            <p class="mt-10 text-center text-[11px] font-medium uppercase tracking-wider text-slate-400">© {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
