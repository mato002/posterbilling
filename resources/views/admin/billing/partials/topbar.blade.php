<header class="rb-topbar shrink-0 border-b border-slate-200/80 bg-white/95 backdrop-blur-sm">
    <div class="flex flex-col gap-3 px-4 py-3 lg:px-5">
        <div class="flex min-w-0 items-start justify-between gap-3 lg:items-center">
            <div class="flex min-w-0 flex-1 items-start gap-2.5 lg:items-center lg:gap-3">
                <button
                    type="button"
                    @click="sidebarOpen = !sidebarOpen"
                    class="mt-0.5 inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 shadow-sm transition hover:bg-slate-50 lg:hidden"
                    :aria-expanded="sidebarOpen"
                    aria-controls="admin-billing-sidebar"
                    aria-label="Open navigation"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-cyan-700">@yield('eyebrow', 'Billing Operations')</p>
                    <h1 class="truncate text-lg font-bold tracking-tight text-slate-950 sm:text-xl">@yield('page_title', 'Dashboard')</h1>
                </div>
            </div>

            <div class="hidden max-w-md flex-1 px-4 lg:block xl:max-w-lg">
                <label class="relative block">
                    <span class="sr-only">Search billing records</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" placeholder="Search customers, invoices, subscriptions…" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm text-slate-700 outline-none transition focus:border-cyan-500 focus:bg-white focus:ring-2 focus:ring-cyan-100" />
                </label>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <div class="hidden items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] font-medium text-slate-600 sm:flex">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ data_get($operationalStatus ?? [], 'gateway', ucfirst((string) config('billing.active_gateway', 'demo'))) }}
                    </span>
                    <span class="text-slate-300">|</span>
                    <span>{{ data_get($operationalStatus ?? [], 'processing', 'Ready') }}</span>
                </div>

                <button type="button" class="relative rounded-lg border border-slate-200 bg-white p-2 text-slate-600 shadow-sm transition hover:bg-slate-50" aria-label="Notifications">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if(! empty($billingAlerts) && $billingAlerts->count())
                        <span class="absolute -right-0.5 -top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[9px] font-bold text-white">{{ min($billingAlerts->count(), 9) }}</span>
                    @endif
                </button>

                @if($authUser ?? null)
                    <x-dropdown align="right" width="w-56" contentClasses="py-1 bg-white">
                        <x-slot name="trigger">
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white py-1 pl-1 pr-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50" aria-label="Account menu">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ ($profileInitials ?? '') !== '' ? $profileInitials : 'U' }}</span>
                                <span class="hidden max-w-[7rem] truncate md:inline">{{ $authUser->name }}</span>
                                <svg class="hidden h-3.5 w-3.5 text-slate-400 md:block" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $authUser->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $authUser->email }}</p>
                            </div>
                            <x-dropdown-link :href="route('profile.edit')" class="text-slate-700">{{ __('Profile') }}</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" class="text-slate-700" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-slate-500 lg:hidden">
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700 ring-1 ring-emerald-600/20">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Gateway live
            </span>
            <span>Next run: {{ data_get($operationalStatus ?? [], 'next_run', 'Scheduled') }}</span>
        </div>

        <div class="hidden flex-wrap items-center gap-2 border-t border-slate-100 pt-2 text-[11px] font-medium text-slate-500 lg:flex">
            <span class="rounded-md bg-slate-100 px-2 py-1">Processing: <span class="text-slate-800">{{ data_get($operationalStatus ?? [], 'processing', 'Ready') }}</span></span>
            <span class="rounded-md bg-slate-100 px-2 py-1">Next billing run: <span class="text-slate-800">{{ data_get($operationalStatus ?? [], 'next_run', '—') }}</span></span>
            <span class="rounded-md bg-slate-100 px-2 py-1">Mode: <span class="text-slate-800">{{ data_get($operationalStatus ?? [], 'mode', 'Demo') }}</span></span>
            @yield('header_meta')
        </div>
    </div>
</header>
