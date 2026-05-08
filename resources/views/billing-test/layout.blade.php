<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Payment Testing Interface')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-slate-100 text-slate-900 font-sans antialiased">
@php
    $isRoute = fn ($pattern) => request()->routeIs($pattern);
    $linkClass = fn ($active) => 'flex items-center rounded-lg px-3 py-2 text-sm font-medium transition ' . ($active ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white');
@endphp
<div class="flex h-screen w-full overflow-hidden">
    <aside class="flex h-screen w-56 shrink-0 flex-col overflow-hidden bg-slate-900 text-white xl:w-64">
        <div class="shrink-0 border-b border-white/10 px-5 py-5">
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-indigo-400">Testing Mode</p>
            <h1 class="mt-2 text-xl font-bold tracking-tight">Payment Testing</h1>
            <p class="mt-1 text-xs text-slate-400">Simulate billing operations</p>
        </div>
        <nav class="min-h-0 flex-1 space-y-2 overflow-x-hidden overflow-y-scroll px-4 py-5">
            <a class="{{ $linkClass($isRoute('billing_test.index')) }}" href="{{ route('billing_test.index') }}">Home</a>
            <a class="{{ $linkClass($isRoute('billing_test.setup')) }}" href="{{ route('billing_test.setup') }}">Create Test Subscription</a>
        </nav>
    </aside>

    <div class="flex h-screen min-w-0 flex-1 flex-col overflow-hidden">
        <header class="shrink-0 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
            <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">@yield('eyebrow', 'Payment Testing Interface')</p>
                    <h2 class="truncate text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">@yield('page_title', 'Dashboard')</h2>
                </div>
            </div>
        </header>

        <main class="min-h-0 min-w-0 flex-1 overflow-x-hidden overflow-y-scroll p-4 sm:p-6 lg:p-8">
            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4 border border-green-200">
                    <div class="flex">
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-md bg-red-50 p-4 border border-red-200">
                    <div class="flex">
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 rounded-md bg-yellow-50 p-4 border border-yellow-200">
                    <div class="flex">
                        <div class="ml-3">
                            <p class="text-sm font-medium text-yellow-800">{{ session('warning') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
        
        <footer class="shrink-0 border-t border-slate-200 bg-white px-4 py-4 text-sm text-slate-500 sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} Payment Testing System.</p>
        </footer>
    </div>
</div>
@yield('scripts')
</body>
</html>
