<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use App\Services\RecurringSubscriptionService;
use Illuminate\Http\Request;

class BillingSubscriptionController extends Controller
{
    public function index() { return view('billing.subscriptions.index', ['subscriptions' => BillingSubscription::with('plan')->latest()->get()]); }
    public function show(BillingSubscription $billingSubscription) { return view('billing.subscriptions.show', ['subscription' => $billingSubscription->load('plan', 'invoices', 'paymentAttempts')]); }
    public function create() {
        return view('billing.subscriptions.create', [
            'plans' => BillingPlan::where('is_active', true)->get(),
            'gatewayMode' => (string) config('billing.gateway_mode', 'demo'),
            'activeGateway' => (string) config('billing.active_gateway', 'demo'),
            'verificationMethod' => (string) config('billing.verification_method', 'zero_auth'),
        ]);
    }
    public function store(Request $request, RecurringSubscriptionService $service) {
        $data = $request->validate([
            'billing_plan_id' => 'required|exists:billing_plans,id', 'customer_name' => 'required|string|max:255', 'customer_phone' => 'required|string|max:50',
            'customer_email' => 'required|email|max:255', 'service_address' => 'required|string', 'accept_mandate' => 'required|accepted',
            'demo_mode' => 'nullable|in:success,failed_verification', 'demo_charge_mode' => 'nullable|in:success,insufficient_funds,expired_card,invalid_card,insufficient_funds_then_success',
            'billable_type' => 'nullable|string|max:255', 'billable_id' => 'nullable|integer',
        ]);
        if ((string) config('billing.gateway_mode', 'demo') !== 'demo') {
            unset($data['demo_mode'], $data['demo_charge_mode']);
        }
        $created = $service->createPendingSubscription($data + ['mandate_text' => 'I authorize recurring card billing for my subscription.', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
        return redirect($created['verification']['redirect_url'] ?? route('billing.subscribe.success'));
    }
    public function cancel(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'cancelled', 'cancelled_at' => now()]); return back(); }
    public function suspend(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'suspended']); return back(); }
    public function reactivate(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'active']); return back(); }
}
