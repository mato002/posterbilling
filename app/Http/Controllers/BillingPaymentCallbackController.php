<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Services\RecurringSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class BillingPaymentCallbackController extends Controller
{
    public function handleCardVerificationCallback(Request $request, RecurringSubscriptionService $service): RedirectResponse
    {
        $subscriptionId = (int) $request->input('subscription_id', 0);
        $reference = (string) (
            $request->query('reference')
            ?: $request->query('trxref')
            ?: $request->input('reference')
            ?: $request->input('provider_reference', '')
        );

        if ($subscriptionId > 0 && $reference !== '') {
            $already = BillingPaymentAttempt::where('billing_subscription_id', $subscriptionId)
                ->where('provider_reference', $reference)
                ->where('attempt_type', 'initial_verification')
                ->where('status', 'successful')
                ->exists();
            if ($already) {
                return redirect()->route('billing.subscribe.success');
            }
        }

        $service->handleVerificationCallback([
            'subscription_id' => $subscriptionId,
            'reference' => $reference,
            'provider_reference' => $reference,
            'status' => $request->input('status', 'failed'),
        ]);

        return redirect()->route('billing.subscribe.success');
    }

    public function handleChargeCallback(Request $request): JsonResponse
    {
        if ($this->shouldHandlePaystackWebhook($request)) {
            return $this->handlePaystackWebhook($request, app(RecurringSubscriptionService::class));
        }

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

    private function shouldHandlePaystackWebhook(Request $request): bool
    {
        return (string) config('billing.gateway_mode') === 'real'
            && (string) config('billing.active_gateway') === 'paystack'
            && $request->hasHeader('X-Paystack-Signature');
    }

    private function handlePaystackWebhook(Request $request, RecurringSubscriptionService $subscriptionService): JsonResponse
    {
        if (! $this->paystackSignatureValid($request)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }
        if (! $this->paystackWebhookIpAllowed($request)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');
        if ($event !== 'charge.success') {
            return response()->json(['message' => 'Ignored']);
        }

        $data = (array) ($payload['data'] ?? []);
        $reference = (string) ($data['reference'] ?? '');
        $purpose = (string) data_get($data, 'metadata.purpose', '');
        $isVerification = $purpose === 'card_verification' || str_starts_with($reference, 'SUB-');

        if ($isVerification) {
            if ($reference !== '' && BillingPaymentAttempt::where('provider_reference', $reference)
                ->where('attempt_type', 'initial_verification')
                ->where('status', 'successful')
                ->exists()) {
                return response()->json(['message' => 'Duplicate ignored']);
            }

            $subscriptionId = (int) data_get($data, 'metadata.billing_subscription_id', 0);
            if ($subscriptionId < 1) {
                Log::warning('Paystack charge.success missing billing_subscription_id', ['reference' => $reference]);

                return response()->json(['message' => 'Missing subscription metadata'], 422);
            }

            try {
                $subscriptionService->handleVerificationCallback([
                    'subscription_id' => $subscriptionId,
                    'paystack_charge' => $data,
                    'reference' => $reference,
                    'provider_reference' => $reference,
                ]);
            } catch (Throwable $e) {
                Log::error('Paystack verification webhook failed', ['exception' => $e]);

                return response()->json(['message' => 'Processing failed'], 500);
            }

            return response()->json(['message' => 'OK']);
        }

        if ($purpose === 'recurring_charge' || str_starts_with($reference, 'CHG-')) {
            $this->recordPaystackRecurringChargeFromWebhook($data);

            return response()->json(['message' => 'OK']);
        }

        return response()->json(['message' => 'Ignored charge type']);
    }

    private function paystackSignatureValid(Request $request): bool
    {
        $secret = (string) config('billing.gateways.paystack.webhook_secret', '');
        if ($secret === '') {
            $secret = (string) config('billing.gateways.paystack.secret_key', '');
        }
        if ($secret === '') {
            return false;
        }
        $signature = (string) $request->header('X-Paystack-Signature', '');
        if ($signature === '') {
            return false;
        }
        $expected = hash_hmac('sha512', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    private function paystackWebhookIpAllowed(Request $request): bool
    {
        $allowed = config('billing.gateways.paystack.webhook_allowed_ips', []);
        if (! is_array($allowed) || $allowed === []) {
            return true;
        }

        return in_array((string) $request->ip(), $allowed, true);
    }

    /**
     * @param  array<string, mixed>  $data  Paystack charge.success data object
     */
    private function recordPaystackRecurringChargeFromWebhook(array $data): void
    {
        $reference = (string) ($data['reference'] ?? '');
        if ($reference === '' || BillingPaymentAttempt::where('provider_reference', $reference)->exists()) {
            return;
        }

        $subscriptionId = (int) data_get($data, 'metadata.billing_subscription_id', 0);
        if ($subscriptionId < 1) {
            return;
        }

        $invoiceId = data_get($data, 'metadata.billing_invoice_id');
        $invoiceId = $invoiceId !== null && $invoiceId !== '' ? (int) $invoiceId : null;
        $successful = ($data['status'] ?? '') === 'success';
        $subunits = (int) ($data['amount'] ?? 0);
        $amountMajor = $this->paystackSubunitsToMajor($subunits);
        $currency = strtoupper((string) ($data['currency'] ?? config('billing.currency', 'KES')));

        DB::transaction(function () use ($data, $reference, $subscriptionId, $invoiceId, $successful, $amountMajor, $currency) {
            $invoice = $invoiceId !== null ? BillingInvoice::lockForUpdate()->find($invoiceId) : null;

            BillingPaymentAttempt::create([
                'billing_subscription_id' => $subscriptionId,
                'billing_invoice_id' => $invoiceId,
                'attempt_type' => 'full_charge',
                'attempted_amount' => $amountMajor,
                'successful_amount' => $successful ? $amountMajor : 0,
                'currency' => $currency,
                'status' => $successful ? 'successful' : 'failed',
                'provider_name' => 'paystack',
                'provider_reference' => $reference,
                'provider_response_code' => (string) ($data['gateway_response'] ?? ''),
                'failure_reason' => $successful ? null : (string) ($data['gateway_response'] ?? 'charge_failed'),
                'attempted_at' => now(),
                'raw_response' => $this->sanitizePayload($data),
            ]);

            if ($invoice && $successful && $amountMajor > 0) {
                $invoice->amount_paid = round((float) $invoice->amount_paid + $amountMajor, 2);
                $invoice->balance = round((float) $invoice->amount_due - (float) $invoice->amount_paid, 2);
                $invoice->status = $invoice->balance <= 0 ? 'paid' : 'partially_paid';
                if ($invoice->status === 'paid') {
                    $invoice->paid_at = now();
                }
                $invoice->save();
            }
        });
    }

    private function paystackSubunitsToMajor(int $subunits): float
    {
        if ($subunits <= 0) {
            return 0.0;
        }

        return round($subunits / 100, 2);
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
