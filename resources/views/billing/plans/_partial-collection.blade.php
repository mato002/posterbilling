@php
    $useCustom = (bool) old('use_custom_partial_collection', $plan->use_custom_partial_collection ?? false);
@endphp
<fieldset class="mt-8 rounded-xl border border-slate-200 bg-slate-50/50 p-5">
    <legend class="px-1 text-sm font-bold uppercase tracking-wide text-slate-700">Partial collection (optional)</legend>
    <p class="mt-1 text-sm text-slate-500">Override global recovery amounts for this plan only. Leave unchecked to use <a href="{{ route('admin.billing.settings') }}" class="font-medium text-cyan-700 underline">billing settings</a>.</p>

    <label class="mt-4 flex items-start gap-3">
        <input type="hidden" name="use_custom_partial_collection" value="0">
        <input type="checkbox" name="use_custom_partial_collection" value="1" class="mt-1 rounded border-slate-300" @checked($useCustom)>
        <span class="text-sm font-semibold text-slate-800">Use custom fallback ladder for this plan</span>
    </label>

    <div class="mt-4 grid gap-4 {{ $useCustom ? '' : 'opacity-60' }}">
        <label class="block max-w-xs">
            <span class="text-sm font-medium text-slate-700">Minimum partial amount</span>
            <input type="number" step="0.01" min="0" name="minimum_partial_amount" value="{{ old('minimum_partial_amount', $plan->minimum_partial_amount ?? '') }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Fallback percentages</span>
            <input type="text" name="fallback_percentages" value="{{ old('fallback_percentages', isset($plan) ? \App\Models\BillingSetting::formatPercentages($plan->fallback_percentages ?? []) : '') }}" placeholder="75, 50, 25" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Fixed fallback amounts</span>
            <textarea name="fallback_fixed_amounts" rows="4" placeholder="100000&#10;90000" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 font-mono text-sm">{{ old('fallback_fixed_amounts', isset($plan) ? \App\Models\BillingSetting::formatAmounts($plan->fallback_fixed_amounts ?? []) : '') }}</textarea>
        </label>
    </div>
</fieldset>
