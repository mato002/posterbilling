@extends('admin.billing.layout')

@section('title', 'Billing Settings')
@section('page_title', 'Billing Settings')

@section('content')
<div class="space-y-6">
    @if (session('billing_admin_status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-900" role="status">
            {{ session('billing_admin_status') }}
        </div>
    @endif

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
        <p class="max-w-3xl text-sm leading-relaxed text-slate-600">
            Configure how recurring charges recover when a customer’s card has insufficient funds. After the full plan amount fails, the system tries each fallback amount below (largest first) until one succeeds.
        </p>
        <p class="mt-2 text-sm text-slate-500">
            Example: for a 100,000 balance, enter fixed amounts <span class="font-mono text-slate-700">100000, 90000, 80000</span> on separate lines or comma-separated.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.billing.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
            <h2 class="text-base font-semibold text-slate-950">Partial collection</h2>
            <p class="mt-1 text-sm text-slate-500">Enable stepped recovery when full charges are declined for insufficient funds.</p>

            <div class="mt-6 space-y-6">
                <label class="flex items-start gap-3">
                    <input type="hidden" name="partial_billing_enabled" value="0">
                    <input type="checkbox" name="partial_billing_enabled" value="1" class="mt-1 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500" @checked(old('partial_billing_enabled', $setting->partial_billing_enabled))>
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Enable partial billing recovery</span>
                        <span class="mt-0.5 block text-sm text-slate-500">When off, insufficient-funds failures will not run the fallback ladder.</span>
                    </span>
                </label>

                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-800">Minimum partial amount</span>
                        <input type="number" step="0.01" min="0" name="minimum_partial_amount" value="{{ old('minimum_partial_amount', $setting->minimum_partial_amount) }}" required class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 @error('minimum_partial_amount') border-red-400 @enderror">
                        @error('minimum_partial_amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-800">Default currency</span>
                        <input type="text" name="currency" maxlength="3" value="{{ old('currency', $setting->currency) }}" required class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm uppercase outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 @error('currency') border-red-400 @enderror">
                        @error('currency')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </label>
                </div>

                <label class="block">
                    <span class="text-sm font-semibold text-slate-800">Fallback percentages</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Percent of the remaining invoice balance, e.g. <span class="font-mono">75, 50, 25</span></span>
                    <input type="text" name="fallback_percentages" value="{{ old('fallback_percentages', \App\Models\BillingSetting::formatPercentages($setting->fallback_percentages ?? [])) }}" placeholder="75, 50, 25" class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 @error('fallback_percentages') border-red-400 @enderror">
                    @error('fallback_percentages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block">
                    <span class="text-sm font-semibold text-slate-800">Fixed fallback amounts</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Absolute amounts to try (largest first), one per line or comma-separated</span>
                    <textarea name="fallback_fixed_amounts" rows="6" placeholder="100000&#10;90000&#10;80000" class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 font-mono text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 @error('fallback_fixed_amounts') border-red-400 @enderror">{{ old('fallback_fixed_amounts', \App\Models\BillingSetting::formatAmounts($setting->fallback_fixed_amounts ?? [])) }}</textarea>
                    @error('fallback_fixed_amounts')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
            <h2 class="text-base font-semibold text-slate-950">Retry &amp; suspension</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-semibold text-slate-800">Max charge attempts per day</span>
                    <input type="number" min="1" max="50" name="max_daily_attempts_per_subscription" value="{{ old('max_daily_attempts_per_subscription', $setting->max_daily_attempts_per_subscription) }}" required class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold text-slate-800">Suspend after days past due</span>
                    <input type="number" min="1" max="365" name="suspend_after_days_past_due" value="{{ old('suspend_after_days_past_due', $setting->suspend_after_days_past_due) }}" required class="mt-2 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                </label>
            </div>

            <label class="mt-6 flex items-start gap-3">
                <input type="hidden" name="allow_service_on_partial_payment" value="0">
                <input type="checkbox" name="allow_service_on_partial_payment" value="1" class="mt-1 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500" @checked(old('allow_service_on_partial_payment', $setting->allow_service_on_partial_payment))>
                <span>
                    <span class="block text-sm font-semibold text-slate-800">Allow service while partially paid</span>
                    <span class="mt-0.5 block text-sm text-slate-500">If enabled, subscriptions with a partial balance may still be treated as service-eligible.</span>
                </span>
            </label>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">Save settings</button>
            <a href="{{ route('admin.billing.dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</div>
@endsection
