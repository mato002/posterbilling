<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use App\Services\RecurringSubscriptionService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class BillingSubscriptionController extends Controller
{
    public function index() { return view('billing.subscriptions.index', ['subscriptions' => BillingSubscription::with('plan')->latest()->get()]); }
    public function show(BillingSubscription $billingSubscription) { return view('billing.subscriptions.show', ['subscription' => $billingSubscription->load('plan', 'invoices', 'paymentAttempts')]); }
    public function create(Request $request) {
        $plans = BillingPlan::where('is_active', true)->orderBy('name')->get();

        return view('billing.subscriptions.create', [
            'plans' => $plans,
            'plansJson' => $plans->map(fn (BillingPlan $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'currency' => $p->currency,
                'cycle' => $p->billing_cycle,
            ])->values()->all(),
            'gatewayMode' => (string) config('billing.gateway_mode', 'demo'),
            'activeGateway' => (string) config('billing.active_gateway', 'demo'),
            'termsUrl' => config('billing.terms_url'),
            'prefillBillableType' => $request->query('billable_type'),
            'prefillBillableId' => $request->query('billable_id'),
        ]);
    }
    public function store(Request $request, RecurringSubscriptionService $service) {
        $data = $request->validate([
            'billing_plan_id' => 'required|exists:billing_plans,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'customer_email' => 'required|email|max:255',
            'address_line_1' => 'required|string|max:255',
            'city' => 'required|string|max:120',
            'postal_code' => 'required|string|max:32',
            'accept_mandate' => 'required|accepted',
            'demo_mode' => 'nullable|in:success,failed_verification',
            'demo_charge_mode' => 'nullable|in:success,insufficient_funds,expired_card,invalid_card,insufficient_funds_then_success',
            'billable_type' => 'nullable|string|max:255',
            'billable_id' => 'nullable|integer',
        ]);
        if ((string) config('billing.gateway_mode', 'demo') !== 'demo') {
            unset($data['demo_mode'], $data['demo_charge_mode']);
        }
        $serviceAddress = trim($data['address_line_1'])."\n".trim($data['city']).', '.trim($data['postal_code']);
        unset($data['address_line_1'], $data['city'], $data['postal_code']);
        $data['service_address'] = $serviceAddress;

        try {
            $created = $service->createPendingSubscription($data + ['mandate_text' => 'I authorize recurring card billing for my subscription.', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
        } catch (RuntimeException $e) {
            Log::warning('billing.subscribe: payment provider did not return a checkout URL', [
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('billing.subscribe')
                ->withInput()
                ->with('gateway_error', $e->getMessage());
        } catch (ConnectionException $e) {
            Log::warning('billing.subscribe: connection to payment provider failed', [
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('billing.subscribe')
                ->withInput()
                ->with('gateway_error', 'Could not reach the payment provider. Check your internet connection and SSL configuration (e.g. BILLING_CACERT_PATH), then try again.');
        }

        return redirect()->away($created['verification']['redirect_url']);
    }
    public function cancel(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'cancelled', 'cancelled_at' => now()]); return back(); }
    public function suspend(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'suspended']); return back(); }
    public function reactivate(BillingSubscription $billingSubscription) { $billingSubscription->update(['status' => 'active']); return back(); }
}
