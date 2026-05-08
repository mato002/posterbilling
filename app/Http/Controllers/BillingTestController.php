<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Models\BillingPaymentMandate;
use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BillingTestController extends Controller
{
    public function index()
    {
        $subscriptions = BillingSubscription::with('plan', 'invoices')->latest()->get();
        return view('billing-test.index', compact('subscriptions'));
    }

    public function setup()
    {
        return view('billing-test.setup');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string',
            'customer_email' => 'required|email',
            'customer_phone' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:daily,weekly,monthly',
        ]);

        $plan = BillingPlan::create([
            'name' => 'Test Plan - ' . $validated['amount'] . '/' . $validated['billing_cycle'],
            'description' => 'Test Plan',
            'price' => $validated['amount'],
            'billing_cycle' => $validated['billing_cycle'],
            'currency' => 'KES',
            'is_active' => true,
        ]);

        $subscription = BillingSubscription::create([
            'billing_plan_id' => $plan->id,
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'service_address' => 'N/A',
            'status' => 'pending_verification',
            'starts_at' => now(),
            'next_billing_at' => now(),
            'metadata' => [
                'enable_partial' => true,
                'minimum_partial' => 50,
            ]
        ]);

        BillingPaymentMandate::create([
            'billing_subscription_id' => $subscription->id,
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'mandate_text' => 'I authorize this system to verify my card and automatically charge my saved payment method for recurring billing.',
            'accepted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('billing_test.verify_card', $subscription);
    }

    public function show(BillingSubscription $subscription)
    {
        $subscription->load('plan', 'invoices', 'paymentAttempts', 'mandate');
        return view('billing-test.show', compact('subscription'));
    }

    public function verifyCard(Request $request, BillingSubscription $subscription)
    {
        if (config('billing.gateway_mode') === 'real') {
            $gateway = new \App\Services\Gateways\DummyRealGateway();
            $method = config('billing.verification_method', 'zero_auth');
            $amount = 0;
            
            if ($method === 'small_auth') {
                $amount = config('billing.verification_amount', 100);
            } elseif ($method === 'first_charge') {
                $amount = $subscription->plan->price;
            }
            
            $this->recordAttempt($subscription, null, 'card_verification_started', $amount, 0, 'pending', 'Method: ' . $method);
            
            $result = $gateway->initializeCardVerification(null, $subscription, $amount);
            
            if (isset($result['checkout_url'])) {
                return redirect()->to($result['checkout_url']);
            }
        }

        if ($request->isMethod('get')) {
            return view('billing-test.dummy-checkout', compact('subscription')); // Use dummy checkout view for demo mode too
        }

        // --- DEMO MODE BELOW ---
        $cardNumber = str_replace(' ', '', $request->input('card_number'));
        $lastFour = substr($cardNumber, -4);
        
        $scenario = 'successful_verification';
        if ($lastFour == '9995') $scenario = 'insufficient_funds_then_partial_success';
        if ($lastFour == '0002') $scenario = 'invalid_card';
        if ($lastFour == '0069') $scenario = 'expired_card';
        
        $brand = 'Visa';
        if (\Illuminate\Support\Str::startsWith($cardNumber, '5')) $brand = 'Mastercard';
        
        if ($scenario === 'successful_verification' || $scenario === 'insufficient_funds_then_partial_success') {
            $subscription->update([
                'provider_name' => 'DemoGateway',
                'provider_customer_token' => 'demo_cust_' . \Illuminate\Support\Str::random(10),
                'provider_card_token' => 'demo_card_' . \Illuminate\Support\Str::random(10),
                'card_brand' => $brand,
                'card_last_four' => $lastFour,
                'card_exp_month' => $request->input('exp_month'),
                'card_exp_year' => $request->input('exp_year'),
                'card_verified_at' => now(),
                'status' => 'active'
            ]);
            return redirect()->route('billing_test.verification_result', ['subscription' => $subscription, 'status' => 'success']);
        }

        $subscription->update(['status' => 'pending_verification']);
        
        \App\Models\BillingPaymentAttempt::create([
            'billing_subscription_id' => $subscription->id,
            'attempt_type' => 'initial_verification',
            'attempted_amount' => 0,
            'currency' => $subscription->plan->currency,
            'status' => 'failed',
            'provider_name' => 'DemoGateway',
            'failure_reason' => $scenario,
            'attempted_at' => now(),
        ]);

        return redirect()->route('billing_test.verification_result', ['subscription' => $subscription, 'status' => 'failure']);
    }

    public function handleGatewayCallback(Request $request, BillingSubscription $subscription)
    {
        $gateway = new \App\Services\Gateways\DummyRealGateway();
        $result = $gateway->handleVerificationCallback([
            'card_number' => str_replace(' ', '', $request->input('card_number')),
            'exp_month' => $request->input('exp_month'),
            'exp_year' => $request->input('exp_year'),
            'cvv' => $request->input('cvv')
        ]);

        if ($result['status'] === 'success') {
            $subscription->paymentMethods()->create([
                'provider_name' => config('billing.active_gateway', 'dummy'),
                'provider_customer_token' => $result['provider_customer_token'],
                'provider_card_token' => $result['provider_card_token'],
                'authorization_code' => $result['authorization_code'],
                'card_brand' => $result['card_brand'],
                'card_last_four' => $result['card_last_four'],
                'card_exp_month' => $result['card_exp_month'],
                'card_exp_year' => $result['card_exp_year'],
                'is_default' => true
            ]);

            $subscription->update([
                'card_verified_at' => now(),
                'provider_card_token' => $result['provider_card_token'],
                'card_brand' => $result['card_brand'],
                'card_last_four' => $result['card_last_four'],
                'status' => 'active'
            ]);

            $this->recordAttempt($subscription, null, 'card_verification_successful', 0, 0, 'successful', 'Token saved: ' . $result['provider_card_token']);

            if (config('billing.verification_method') === 'small_auth' && config('billing.auto_void_authorization', true)) {
                $void = $gateway->voidAuthorization($result['reference'] ?? '');
                $this->recordAttempt($subscription, null, 'authorization_voided', config('billing.verification_amount'), 0, 'successful', 'Auth voided');
            }

            return redirect()->route('billing_test.verification_result', ['subscription' => $subscription, 'status' => 'success']);
        }

        $this->recordAttempt($subscription, null, 'card_verification_failed', 0, 0, 'failed', $result['status']);
        $subscription->update(['status' => 'failed_verification']);
        
        return redirect()->route('billing_test.verification_result', ['subscription' => $subscription, 'status' => 'failure']);
    }

    public function verificationResult(Request $request, BillingSubscription $subscription)
    {
        $status = $request->query('status');
        return view('billing-test.result', compact('subscription', 'status'));
    }

    public function billNow(Request $request, BillingSubscription $subscription)
    {
        if (!in_array($subscription->status, ['active', 'past_due'])) {
            return redirect()->route('billing_test.show', $subscription)->with('error', 'Cannot bill non-active subscription.');
        }

        $invoice = $subscription->invoices()->latest()->first();
        
        if ($invoice && $invoice->status === 'paid') {
            return redirect()->route('billing_test.show', $subscription)->with('error', 'Subscription is already fully paid for the current cycle. Simulate next cycle to generate a new invoice.');
        }

        if (!$invoice) {
            $invoice = $this->generateInvoice($subscription);
        }

        $scenario = $request->input('scenario', 'full_success');
        $result = $this->processBilling($subscription, $invoice, $scenario);

        $flashType = $result['status'] === 'full_failure' ? 'error' : ($result['status'] === 'partial_success' ? 'warning' : 'success');
        return redirect()->route('billing_test.show', $subscription)->with($flashType, $result['message']);
    }

    public function retryBalance(Request $request, BillingSubscription $subscription)
    {
        $invoice = $subscription->invoices()->latest()->first();
        if ($invoice && $invoice->balance > 0) {
            $scenario = $request->input('scenario', 'full_success');
            $result = $this->processBilling($subscription, $invoice, $scenario);
            
            $flashType = $result['status'] === 'full_failure' ? 'error' : ($result['status'] === 'partial_success' ? 'warning' : 'success');
            return redirect()->route('billing_test.show', $subscription)->with($flashType, $result['message']);
        }
        return redirect()->route('billing_test.show', $subscription)->with('error', 'No balance to retry. Invoice is already fully paid.');
    }

    public function simulateNextCycle(Request $request, BillingSubscription $subscription)
    {
        $invoice = $subscription->invoices()->latest()->first();
        if ($invoice && $invoice->balance > 0) {
            return redirect()->route('billing_test.show', $subscription)->with('error', 'Cannot simulate next cycle while the current invoice is unpaid. Please retry balance first.');
        }

        $subscription->update(['next_billing_at' => match($subscription->plan->billing_cycle) {
            'daily' => $subscription->next_billing_at->addDay(),
            'weekly' => $subscription->next_billing_at->addWeek(),
            'monthly' => $subscription->next_billing_at->addMonth(),
            default => $subscription->next_billing_at->addMonth(),
        }]);
        
        $newInvoice = $this->generateInvoice($subscription);
        
        $scenario = $request->input('scenario', 'full_success');
        $result = $this->processBilling($subscription, $newInvoice, $scenario);
        
        $flashType = $result['status'] === 'full_failure' ? 'error' : ($result['status'] === 'partial_success' ? 'warning' : 'success');
        return redirect()->route('billing_test.show', $subscription)->with($flashType, "Next cycle simulated. " . $result['message']);
    }

    public function cancel(BillingSubscription $subscription)
    {
        $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        return redirect()->route('billing_test.show', $subscription)->with('success', 'Subscription cancelled.');
    }

    private function generateInvoice(BillingSubscription $subscription)
    {
        return BillingInvoice::create([
            'billing_subscription_id' => $subscription->id,
            'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
            'billing_period_start' => now(),
            'billing_period_end' => match($subscription->plan->billing_cycle) {
                'daily' => now()->addDay(),
                'weekly' => now()->addWeek(),
                'monthly' => now()->addMonth(),
                default => now()->addMonth(),
            },
            'amount_due' => $subscription->plan->price,
            'amount_paid' => 0,
            'balance' => $subscription->plan->price,
            'currency' => $subscription->plan->currency,
            'status' => 'unpaid',
            'due_at' => now(),
        ]);
    }

    private function processBilling(BillingSubscription $subscription, BillingInvoice $invoice, $scenario)
    {
        if ($invoice->balance <= 0) {
            return ['status' => 'already_paid', 'message' => 'Invoice is already fully paid.'];
        }

        $balance = $invoice->balance;

        if (config('billing.gateway_mode') === 'real') {
            return $this->processRealGatewayBilling($subscription, $invoice, $balance);
        }

        // --- DEMO MODE BELOW ---
        if ($scenario === 'full_success') {
            $this->recordAttempt($subscription, $invoice, 'full_charge', $balance, $balance, 'successful');
            $invoice->update(['amount_paid' => $invoice->amount_paid + $balance, 'balance' => 0, 'status' => 'paid', 'paid_at' => now()]);
            $subscription->update(['status' => 'active', 'last_billed_at' => now()]);
            return ['status' => 'full_success', 'message' => "Payment successful. KSh " . number_format($balance, 2) . " collected."];
        } 
        
        if ($scenario === 'insufficient_funds_then_partial_success') {
            $this->recordAttempt($subscription, $invoice, 'full_charge', $balance, 0, 'failed', 'insufficient_funds');
            
            $minimumPartial = config('billing.minimum_partial_amount', 50);
            $successAmount = 0;
            
            // Fallback strategy
            $tryAmounts = [
                round($balance * 0.75, 2),
                round($balance * 0.50, 2),
                round($balance * 0.25, 2),
                500, 200, 100, 50
            ];
            
            // Remove duplicates and amounts >= balance or < minimum
            $tryAmounts = collect($tryAmounts)->filter(fn($amt) => $amt < $balance && $amt >= $minimumPartial)->unique()->values();

            foreach ($tryAmounts as $index => $tryAmount) {
                // In our mock scenario, we'll arbitrarily make the second fallback attempt succeed, or if it's the last one.
                // For KSh 2000, 75% is 1500 (fails), 50% is 1000 (succeeds).
                // So let's just make the amount exactly equal to balance * 0.50 succeed.
                if ($tryAmount <= round($balance * 0.50, 2)) {
                    $successAmount = $tryAmount;
                    $this->recordAttempt($subscription, $invoice, 'partial_charge', $tryAmount, $successAmount, 'successful');
                    break;
                } else {
                    $this->recordAttempt($subscription, $invoice, 'partial_charge', $tryAmount, 0, 'failed', 'insufficient_funds');
                }
            }
            
            if ($successAmount > 0) {
                $invoice->update([
                    'amount_paid' => $invoice->amount_paid + $successAmount,
                    'balance' => $invoice->balance - $successAmount,
                    'status' => 'partially_paid'
                ]);
                $subscription->update(['status' => 'past_due']);
                return ['status' => 'partial_success', 'message' => "Partial payment received: KSh " . number_format($successAmount, 2) . ". Remaining balance: KSh " . number_format($invoice->balance, 2) . "."];
            } else {
                $invoice->update(['status' => 'failed']);
                $subscription->update(['status' => 'past_due']);
                return ['status' => 'full_failure', 'message' => "Payment failed. No amount was collected."];
            }
        } 

        // Scenarios: full_failure, expired_card, invalid_card
        $reason = $scenario;
        if ($scenario === 'full_failure') $reason = 'insufficient_funds';
        
        $this->recordAttempt($subscription, $invoice, 'full_charge', $balance, 0, 'failed', $reason);
        $invoice->update(['status' => 'failed']);
        $subscription->update(['status' => 'past_due']);
        
        return ['status' => 'full_failure', 'message' => "Payment failed. No amount was collected."];
    }

    private function processRealGatewayBilling(BillingSubscription $subscription, BillingInvoice $invoice, $balance)
    {
        $paymentMethod = $subscription->defaultPaymentMethod;
        if (!$paymentMethod) {
            $invoice->update(['status' => 'failed']);
            $subscription->update(['status' => 'past_due']);
            return ['status' => 'full_failure', 'message' => 'No verified payment method found. Please verify a card.'];
        }

        $gateway = new \App\Services\Gateways\DummyRealGateway();
        
        // 1. Attempt Full Charge
        $result = $gateway->chargeTokenizedCard($paymentMethod, $balance, $invoice);
        
        if ($result['status'] === 'successful') {
            $this->recordAttempt($subscription, $invoice, 'full_charge', $balance, $result['successful_amount'], 'successful');
            $invoice->update(['amount_paid' => $invoice->amount_paid + $result['successful_amount'], 'balance' => 0, 'status' => 'paid', 'paid_at' => now()]);
            $subscription->update(['status' => 'active', 'last_billed_at' => now()]);
            return ['status' => 'full_success', 'message' => "Real Gateway: Payment successful. KSh " . number_format($result['successful_amount'], 2) . " collected."];
        }

        $this->recordAttempt($subscription, $invoice, 'full_charge', $balance, 0, 'failed', $result['failure_reason']);

        // 2. Halting Failures
        if (in_array($result['failure_reason'], ['expired_card', 'invalid_card', 'suspected_fraud', 'do_not_honor'])) {
            $invoice->update(['status' => 'failed']);
            $subscription->update(['status' => 'past_due']);
            return ['status' => 'full_failure', 'message' => "Real Gateway: Payment failed due to " . str_replace('_', ' ', $result['failure_reason']) . ". Fallback halted."];
        }

        // 3. Partial Fallback (only on insufficient_funds)
        if ($result['failure_reason'] === 'insufficient_funds') {
            $minimumPartial = config('billing.minimum_partial_amount', 50);
            
            $tryAmounts = [
                round($balance * 0.75, 2),
                round($balance * 0.50, 2),
                round($balance * 0.25, 2),
                500, 200, 100, 50
            ];
            
            $tryAmounts = collect($tryAmounts)->filter(fn($amt) => $amt < $balance && $amt >= $minimumPartial)->unique()->values();

            foreach ($tryAmounts as $tryAmount) {
                $partialResult = $gateway->chargeTokenizedCard($paymentMethod, $tryAmount, $invoice);
                
                if ($partialResult['status'] === 'successful') {
                    $this->recordAttempt($subscription, $invoice, 'partial_charge', $tryAmount, $partialResult['successful_amount'], 'successful');
                    
                    $invoice->update([
                        'amount_paid' => $invoice->amount_paid + $partialResult['successful_amount'],
                        'balance' => $invoice->balance - $partialResult['successful_amount'],
                        'status' => 'partially_paid'
                    ]);
                    $subscription->update(['status' => 'past_due']);
                    return ['status' => 'partial_success', 'message' => "Real Gateway: Partial payment received: KSh " . number_format($partialResult['successful_amount'], 2) . ". Remaining balance: KSh " . number_format($invoice->balance, 2) . "."];
                } else {
                    $this->recordAttempt($subscription, $invoice, 'partial_charge', $tryAmount, 0, 'failed', $partialResult['failure_reason']);
                }
            }
        }

        $invoice->update(['status' => 'failed']);
        $subscription->update(['status' => 'past_due']);
        return ['status' => 'full_failure', 'message' => "Real Gateway: All payment attempts failed."];
    }

    private function recordAttempt($subscription, $invoice, $type, $attempted, $successful, $status, $reason = null)
    {
        BillingPaymentAttempt::create([
            'billing_subscription_id' => $subscription->id,
            'billing_invoice_id' => $invoice ? $invoice->id : null,
            'attempt_type' => $type,
            'attempted_amount' => $attempted,
            'successful_amount' => $successful,
            'currency' => $invoice ? $invoice->currency : $subscription->plan->currency,
            'status' => $status,
            'provider_name' => 'DemoGateway',
            'failure_reason' => $reason,
            'attempted_at' => now(),
        ]);
    }


}
