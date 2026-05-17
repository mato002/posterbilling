<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Models\BillingSetting;
use Illuminate\Http\Request;

class BillingPlanController extends Controller
{
    public function index()
    {
        return view('billing.plans.index', ['plans' => BillingPlan::latest()->get()]);
    }

    public function create()
    {
        return view('billing.plans.create');
    }

    public function store(Request $request)
    {
        BillingPlan::create($this->validatedPlan($request));

        return redirect()->route('admin.billing.plans.index');
    }

    public function edit(BillingPlan $plan)
    {
        return view('billing.plans.edit', ['plan' => $plan]);
    }

    public function update(Request $request, BillingPlan $plan)
    {
        $plan->update($this->validatedPlan($request));

        return redirect()->route('admin.billing.plans.index');
    }

    public function destroy(BillingPlan $plan)
    {
        $plan->update(['is_active' => false]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPlan(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,weekly,daily',
            'currency' => 'nullable|string|max:3',
            'is_active' => 'nullable|boolean',
            'use_custom_partial_collection' => 'nullable|boolean',
            'minimum_partial_amount' => 'nullable|numeric|min:0',
            'fallback_percentages' => 'nullable|string|max:500',
            'fallback_fixed_amounts' => 'nullable|string|max:5000',
        ]);

        $useCustom = $request->boolean('use_custom_partial_collection');

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'billing_cycle' => $data['billing_cycle'],
            'currency' => strtoupper($data['currency'] ?? 'KES'),
            'is_active' => $request->boolean('is_active', true),
            'use_custom_partial_collection' => $useCustom,
            'minimum_partial_amount' => $useCustom ? ($data['minimum_partial_amount'] ?? null) : null,
            'fallback_percentages' => $useCustom
                ? BillingSetting::parsePercentages($data['fallback_percentages'] ?? null)
                : null,
            'fallback_fixed_amounts' => $useCustom
                ? BillingSetting::parseAmounts($data['fallback_fixed_amounts'] ?? null)
                : null,
        ];
    }
}
