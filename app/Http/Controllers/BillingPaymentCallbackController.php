<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Services\RecurringSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingPaymentCallbackController extends Controller
{
    public function handleCardVerificationCallback(Request $request, RecurringSubscriptionService $service)
    {
        $providerReference = (string) $request->input('provider_reference', '');
        if ($providerReference !== '' && BillingPaymentAttempt::where('provider_reference', $providerReference)->exists()) {
            return redirect()->route('billing.subscribe.success');
        }
        $service->handleVerificationCallback([
            'subscription_id' => (int) $request->input('subscription_id'),
            'status' => $request->input('status', 'failed'),
            'provider_reference' => $providerReference,
        ]);
        return redirect()->route('billing.subscribe.success');
    }

    public function handleChargeCallback(Request $request)
    {
        $sanitizedPayload = $this->sanitizePayload($request->all());
        Log::info('Billing webhook payload', ['payload' => $sanitizedPayload]);
        if (! $this->verifyWebhookSignature($request)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }
        $providerReference = (string) $request->input('provider_reference', '');
        if ($providerReference !== '' && BillingPaymentAttempt::where('provider_reference', $providerReference)->exists()) {
            return response()->json(['message' => 'Duplicate ignored']);
        }
        DB::transaction(function () use ($request, $sanitizedPayload) {
            $invoice = null;
            if ($request->filled('invoice_id')) {
                $invoice = BillingInvoice::lockForUpdate()->find($request->input('invoice_id'));
            }

            BillingPaymentAttempt::create([
                'billing_subscription_id' => (int) $request->input('subscription_id'),
                'billing_invoice_id' => $request->input('invoice_id'),
                'attempt_type' => 'retry',
                'attempted_amount' => (float) $request->input('amount', 0),
                'successful_amount' => (float) $request->input('successful_amount', 0),
                'currency' => config('billing.currency', 'KES'),
                'status' => $request->boolean('successful') ? 'successful' : 'failed',
                'provider_name' => config('billing.active_gateway', 'demo'),
                'provider_reference' => $request->input('provider_reference'),
                'provider_response_code' => $request->input('response_code'),
                'failure_reason' => $request->input('failure_reason'),
                'attempted_at' => now(),
                'raw_response' => $sanitizedPayload,
            ]);

            if ($invoice) {
                $successfulAmount = (float) $request->input('successful_amount', 0);
                if ($successfulAmount > 0) {
                    $invoice->amount_paid = round((float) $invoice->amount_paid + $successfulAmount, 2);
                    $invoice->balance = round((float) $invoice->amount_due - (float) $invoice->amount_paid, 2);
                    $invoice->status = $invoice->balance <= 0 ? 'paid' : 'partially_paid';
                    if ($invoice->status === 'paid') {
                        $invoice->paid_at = now();
                    }
                    $invoice->save();
                }
            }
        });
        return response()->json(['message' => 'Webhook received']);
    }

    private function verifyWebhookSignature(Request $request): bool
    {
        $mode = (string) config('billing.gateway_mode', 'demo');
        if ($mode !== 'real') {
            return true;
        }

        if (! (bool) config('billing.webhook.require_signature_in_real_mode', true)) {
            return true;
        }

        $activeGateway = (string) config('billing.active_gateway', 'demo');
        $secret = (string) config("billing.gateways.{$activeGateway}.webhook_secret", '');
        $signature = (string) $request->header('X-Billing-Signature', '');
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    private function sanitizePayload(array $payload): array
    {
        return collect($payload)->except(['card_number', 'pan', 'cvv', 'cvc', 'security_code'])->all();
    }
}
