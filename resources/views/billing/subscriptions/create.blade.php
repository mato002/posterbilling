@extends('billing.layout')

@section('page_title', 'Complete subscription')

@section('content')
    @php
        $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
        $isPaystack = $activeGateway === 'paystack';
        $firstPlan = $plans->first();
        $plansJsonFull = $plans->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->price,
            'currency' => $p->currency,
            'cycle' => $p->billing_cycle,
            'description' => (string) ($p->description ?? ''),
        ])->values()->all();
    @endphp

    @if (session('gateway_error'))
        <div class="mb-6 rounded-2xl border border-red-200/90 bg-red-50 px-5 py-4 text-sm text-red-950 shadow-sm" role="alert">
            <p class="font-semibold text-red-900">Payment could not be started</p>
            <p class="mt-1.5 text-red-800/95">{{ session('gateway_error') }}</p>
            <p class="mt-2 text-xs font-medium text-red-800/80">No card was charged. Resolve the issue below, then try again.</p>
        </div>
    @endif

    <div
        class="w-full overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-[0_4px_24px_-4px_rgba(15,23,42,0.08),0_1px_3px_rgba(15,23,42,0.06)]"
        x-data="billingSubscribeForm({
            plans: @js($plansJsonFull),
            selectedId: @js($firstPlan ? (int) $firstPlan->id : null),
            submitLabel: @js($gatewayMode === 'demo' ? 'Continue in test mode' : 'Proceed to Secure Verification'),
        })"
    >
        {{-- Page intro --}}
        <div class="border-b border-slate-100 bg-gradient-to-b from-white to-slate-50/80 px-6 py-8 sm:px-10 sm:py-10">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[1.65rem] sm:leading-tight">
                        Complete Your Subscription
                    </h1>
                    <p class="mt-2.5 text-[15px] leading-relaxed text-slate-600">
                        Securely activate your billing plan using card verification{{ $isPaystack ? ' powered by Paystack' : '' }}.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50/90 px-3 py-1.5 text-xs font-semibold text-emerald-900">
                        <svg class="h-3.5 w-3.5 shrink-0 text-emerald-700" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        Secure checkout
                    </span>
                    @if($isPaystack)
                        <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800">Powered by Paystack</span>
                    @endif
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Encrypted verification</span>
                </div>
            </div>
            @if($gatewayMode === 'demo')
                <p class="mt-6 inline-flex rounded-lg border border-amber-200/90 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950">
                    Test mode — simulation only; no real charges
                </p>
            @endif
        </div>

        <div class="grid min-h-[32rem] grid-cols-1 items-stretch gap-0 lg:grid-cols-[minmax(0,1fr)_minmax(320px,400px)] xl:grid-cols-[minmax(0,1fr)_420px]">
            {{-- Form column --}}
            <div class="border-b border-slate-100 px-6 py-8 sm:px-8 lg:border-b-0 lg:border-r lg:border-slate-100 lg:py-10">
                <form
                    id="billingSubscribeForm"
                    method="POST"
                    action="{{ route('billing.subscribe.store') }}"
                    class="space-y-8"
                    @submit="submitting = true"
                >
                    @csrf
                    <input type="hidden" name="billable_type" value="{{ old('billable_type', $prefillBillableType) }}">
                    <input type="hidden" name="billable_id" value="{{ old('billable_id', $prefillBillableId) }}">

                    {{-- Plan --}}
                    <div>
                        <label for="billing_plan_id" class="mb-2 block text-[13px] font-semibold uppercase tracking-wide text-slate-500">Plan</label>
                        <div class="relative">
                            <select
                                id="billing_plan_id"
                                name="billing_plan_id"
                                required
                                x-model.number="selectedId"
                                class="block w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white py-3.5 pl-4 pr-12 text-[15px] font-semibold text-slate-900 shadow-sm transition hover:border-slate-300 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('billing_plan_id') border-red-400 ring-red-100 @enderror"
                            >
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->billing_cycle }} · {{ $plan->currency }} {{ number_format((float) $plan->price, 2) }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </div>
                        @error('billing_plan_id')
                            <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="mt-3 min-h-[2.75rem] text-sm leading-relaxed text-slate-600" x-show="plan() && plan().description" x-cloak x-text="plan().description"></div>
                    </div>

                    {{-- Your details --}}
                    <div>
                        <h2 class="mb-5 border-b border-slate-100 pb-2 text-[13px] font-bold uppercase tracking-wide text-slate-800">Your Details</h2>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="customer_name" class="mb-2 block text-sm font-semibold text-slate-800">Full name</label>
                                <input id="customer_name" name="customer_name" type="text" autocomplete="name" value="{{ old('customer_name') }}" required placeholder="As shown on your account" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('customer_name') border-red-400 bg-red-50/50 @enderror">
                                @error('customer_name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="customer_phone" class="mb-2 block text-sm font-semibold text-slate-800">Phone number</label>
                                <input id="customer_phone" name="customer_phone" type="tel" autocomplete="tel" value="{{ old('customer_phone') }}" required placeholder="+254 7xx xxx xxx" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('customer_phone') border-red-400 bg-red-50/50 @enderror">
                                @error('customer_phone')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="customer_email" class="mb-2 block text-sm font-semibold text-slate-800">Email address</label>
                                <input id="customer_email" name="customer_email" type="email" autocomplete="email" value="{{ old('customer_email') }}" required placeholder="name@company.com" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('customer_email') border-red-400 bg-red-50/50 @enderror">
                                @error('customer_email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Billing information --}}
                    <div>
                        <h2 class="mb-5 border-b border-slate-100 pb-2 text-[13px] font-bold uppercase tracking-wide text-slate-800">Billing Information</h2>
                        <div class="grid gap-5">
                            <div>
                                <label for="address_line_1" class="mb-2 block text-sm font-semibold text-slate-800">Street address</label>
                                <input id="address_line_1" name="address_line_1" type="text" value="{{ old('address_line_1') }}" required placeholder="Building, street, area" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('address_line_1') border-red-400 bg-red-50/50 @enderror">
                                @error('address_line_1')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="city" class="mb-2 block text-sm font-semibold text-slate-800">City</label>
                                    <input id="city" name="city" type="text" value="{{ old('city') }}" required placeholder="City or town" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('city') border-red-400 bg-red-50/50 @enderror">
                                    @error('city')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="postal_code" class="mb-2 block text-sm font-semibold text-slate-800">Postal code</label>
                                    <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code') }}" required placeholder="e.g. 00100" class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 transition focus:border-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 @error('postal_code') border-red-400 bg-red-50/50 @enderror">
                                    @error('postal_code')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($gatewayMode === 'demo')
                        <details class="rounded-xl border border-dashed border-slate-300/90 bg-slate-50 px-4 py-3 text-sm">
                            <summary class="cursor-pointer font-semibold text-slate-700">Simulation options (developers)</summary>
                            <div class="mt-4 grid gap-4 border-t border-slate-200/80 pt-4 sm:grid-cols-2">
                                <div>
                                    <label for="demo_mode" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">Verification</label>
                                    <select id="demo_mode" name="demo_mode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium">
                                        <option value="success">Success</option>
                                        <option value="failed_verification">Failed verification</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="demo_charge_mode" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">Recurring charge</label>
                                    <select id="demo_charge_mode" name="demo_charge_mode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium">
                                        <option value="success">Success</option>
                                        <option value="insufficient_funds">Insufficient funds</option>
                                        <option value="insufficient_funds_then_success">Insufficient then success</option>
                                        <option value="expired_card">Expired card</option>
                                        <option value="invalid_card">Invalid card</option>
                                    </select>
                                </div>
                            </div>
                        </details>
                    @endif

                    <label class="flex cursor-pointer items-start gap-3.5 rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-slate-50">
                        <input type="checkbox" name="accept_mandate" value="1" required class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20">
                        <span class="text-sm leading-relaxed text-slate-700">
                            I agree to the
                            @if(! empty($termsUrl))
                                <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-2 hover:decoration-slate-500">recurring billing terms</a>
                            @else
                                <span class="font-semibold text-slate-900">recurring billing terms</span>
                            @endif
                            and authorize recurring charges for this subscription.
                        </span>
                    </label>
                    @error('accept_mandate')
                        <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-4 text-[15px] font-semibold text-white shadow-md transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:max-w-md"
                            :disabled="submitting"
                        >
                            <svg class="h-5 w-5 shrink-0 animate-spin text-white/90" x-show="submitting" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="submitting ? 'Please wait…' : submitLabel"></span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Summary column --}}
            <aside class="flex flex-col bg-slate-50/60 px-6 py-8 sm:px-8 lg:min-h-full lg:py-10 xl:px-10">
                <div class="flex flex-1 flex-col lg:sticky lg:top-8">
                    <h2 class="text-[13px] font-bold uppercase tracking-wide text-slate-500">Payment summary</h2>
                    <div class="mt-5 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm">
                        <dl class="space-y-4 text-sm">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                                <dt class="font-medium text-slate-500">Selected plan</dt>
                                <dd class="max-w-[55%] text-right font-semibold text-slate-900" x-text="plan() ? plan().name : '—'"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
                                <dt class="font-medium text-slate-500">Billing cycle</dt>
                                <dd class="font-semibold capitalize text-slate-900" x-text="plan() ? plan().cycle : '—'"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
                                <dt class="font-medium text-slate-500">Currency</dt>
                                <dd class="font-semibold text-slate-900" x-text="plan() ? plan().currency : '—'"></dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-4 border-b border-slate-100 pb-4">
                                <dt class="font-medium text-slate-500">Due today</dt>
                                <dd class="text-right">
                                    <span class="block text-2xl font-bold tabular-nums tracking-tight text-slate-900" x-text="plan() ? fmtMoney(plan()) : '—'"></span>
                                </dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-4 pt-1">
                                <dt class="font-medium text-slate-500">Recurring amount</dt>
                                <dd class="text-right text-base font-semibold tabular-nums text-slate-800" x-text="plan() ? fmtMoney(plan()) : '—'"></dd>
                            </div>
                        </dl>
                        <p class="mt-6 border-t border-slate-100 pt-5 text-xs leading-relaxed text-slate-500">
                            You will be redirected to {{ $isPaystack ? 'Paystack' : 'your payment provider' }} to securely verify your card. We do not store your card details.
                        </p>
                    </div>
                    @if($isPaystack)
                        <p class="mt-5 text-center text-[11px] font-medium text-slate-400">
                            <a href="https://paystack.com" target="_blank" rel="noopener noreferrer" class="text-slate-600 underline decoration-slate-300 underline-offset-2 hover:text-slate-900">Paystack</a>
                            — PCI-DSS compliant processing
                        </p>
                    @endif
                </div>
            </aside>
        </div>
    </div>
@endsection
