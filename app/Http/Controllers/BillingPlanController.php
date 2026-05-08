<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use Illuminate\Http\Request;

class BillingPlanController extends Controller
{
    public function index() { return view('billing.plans.index', ['plans' => BillingPlan::latest()->get()]); }
    public function create() { return view('billing.plans.create'); }
    public function store(Request $request) {
        BillingPlan::create($request->validate([
            'name' => 'required|string|max:255', 'description' => 'nullable|string', 'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,weekly,daily', 'currency' => 'nullable|string|max:3', 'is_active' => 'nullable|boolean',
        ]) + ['is_active' => (bool) $request->boolean('is_active', true)]);
        return redirect()->route('admin.billing.plans.index');
    }
    public function edit(BillingPlan $plan) { return view('billing.plans.edit', ['plan' => $plan]); }
    public function update(Request $request, BillingPlan $plan) {
        $plan->update($request->validate([
            'name' => 'required|string|max:255', 'description' => 'nullable|string', 'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,weekly,daily', 'currency' => 'nullable|string|max:3', 'is_active' => 'nullable|boolean',
        ]) + ['is_active' => (bool) $request->boolean('is_active')]);
        return redirect()->route('admin.billing.plans.index');
    }
    public function destroy(BillingPlan $plan) { $plan->update(['is_active' => false]); return back(); }
}
