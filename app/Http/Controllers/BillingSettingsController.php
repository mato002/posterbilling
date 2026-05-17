<?php

namespace App\Http\Controllers;

use App\Models\BillingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingSettingsController extends Controller
{
    public function edit(): View
    {
        $setting = BillingSetting::current();

        return view('admin.billing.settings', [
            'setting' => $setting,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partial_billing_enabled' => 'nullable|boolean',
            'minimum_partial_amount' => 'required|numeric|min:0',
            'fallback_percentages' => 'nullable|string|max:500',
            'fallback_fixed_amounts' => 'nullable|string|max:5000',
            'max_daily_attempts_per_subscription' => 'required|integer|min:1|max:50',
            'suspend_after_days_past_due' => 'required|integer|min:1|max:365',
            'allow_service_on_partial_payment' => 'nullable|boolean',
            'currency' => 'required|string|size:3',
        ]);

        $setting = BillingSetting::current();
        $setting->update([
            'partial_billing_enabled' => $request->boolean('partial_billing_enabled'),
            'minimum_partial_amount' => $validated['minimum_partial_amount'],
            'fallback_percentages' => BillingSetting::parsePercentages($validated['fallback_percentages'] ?? null),
            'fallback_fixed_amounts' => BillingSetting::parseAmounts($validated['fallback_fixed_amounts'] ?? null),
            'max_daily_attempts_per_subscription' => $validated['max_daily_attempts_per_subscription'],
            'suspend_after_days_past_due' => $validated['suspend_after_days_past_due'],
            'allow_service_on_partial_payment' => $request->boolean('allow_service_on_partial_payment'),
            'currency' => strtoupper($validated['currency']),
        ]);

        return redirect()
            ->route('admin.billing.settings')
            ->with('billing_admin_status', 'Billing collection settings saved. New charges will use this recovery ladder.');
    }
}
