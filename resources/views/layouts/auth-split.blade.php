<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Billing Engine')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        <section class="order-2 relative hidden overflow-hidden bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-900 p-10 lg:block xl:p-16">
            <div class="absolute inset-0 opacity-30">
                <div class="absolute -left-20 top-24 h-72 w-72 rounded-full bg-indigo-500 blur-3xl"></div>
                <div class="absolute bottom-10 right-10 h-80 w-80 rounded-full bg-cyan-500 blur-3xl"></div>
            </div>
            <div class="relative z-10 mx-auto flex h-full max-w-xl flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-cyan-200">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-cyan-500/20 text-cyan-200">B</span>
                        Billing Engine
                    </div>
                    <h1 class="mt-8 text-4xl font-bold leading-tight text-white">@yield('trust_title', 'Recurring Billing Engine')</h1>
                    <p class="mt-4 text-base leading-7 text-slate-300">
                        @yield('trust_lead', 'Automated recurring payments, tokenized billing, invoice recovery, and subscription management.')
                    </p>
                    @hasSection('trust_list')
                        @yield('trust_list')
                    @else
                        <ul class="mt-8 space-y-4 text-sm text-slate-200">
                            <li class="flex items-start gap-3"><span class="mt-0.5 text-emerald-400">✔</span><span>Secure card tokenization</span></li>
                            <li class="flex items-start gap-3"><span class="mt-0.5 text-emerald-400">✔</span><span>Automated recurring billing</span></li>
                            <li class="flex items-start gap-3"><span class="mt-0.5 text-emerald-400">✔</span><span>Partial payment recovery</span></li>
                            <li class="flex items-start gap-3"><span class="mt-0.5 text-emerald-400">✔</span><span>Real-time billing monitoring</span></li>
                        </ul>
                    @endif
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cyan-200">@yield('trust_card_title', 'Billing Analytics Preview')</p>
                    @hasSection('trust_card')
                        @yield('trust_card')
                    @else
                        <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
                            <div class="rounded-xl border border-white/10 bg-slate-900/70 p-3">
                                <p class="text-slate-400">Collection Rate</p>
                                <p class="mt-1 text-xl font-semibold text-white">98.4%</p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-slate-900/70 p-3">
                                <p class="text-slate-400">Failed Retry Recovery</p>
                                <p class="mt-1 text-xl font-semibold text-white">74.1%</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="order-1 flex min-h-screen items-center justify-center bg-slate-100 p-4 sm:p-8">
            <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl sm:p-8">
                <div class="mb-8">
                    <a href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-white">B</span>
                        Billing Engine
                    </a>
                    <h2 class="mt-6 text-3xl font-bold tracking-tight text-slate-900">@yield('heading')</h2>
                    @hasSection('subheading')
                        <p class="mt-2 text-sm text-slate-600">@yield('subheading')</p>
                    @endif
                </div>

                @yield('content')

                @hasSection('footer_note')
                    @yield('footer_note')
                @else
                    <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                        Protected by encrypted authentication and secure session management.
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="rounded-full border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700">SSL Secured</span>
                            <span class="rounded-full border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700">PCI-aware tokenized billing</span>
                            <span class="rounded-full border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700">Secure Access</span>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    @stack('scripts')
</body>
</html>
