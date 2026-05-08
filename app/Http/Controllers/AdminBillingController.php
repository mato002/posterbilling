<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Models\BillingPaymentMandate;
use App\Models\BillingPaymentMethod;
use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminBillingController extends Controller
{
    public function dashboard(): View { return $this->render('dashboard'); }
    public function customers(): View { return $this->render('customers'); }
    public function customerShow(string $customer): View
    {
        $subscriptions = $this->subscriptionsData();
        $customerSubscriptions = $this->subscriptionsForCustomerKey($subscriptions, $customer);
        $profile = $this->customerProfileData($customerSubscriptions);

        return view('admin.billing.customers.show', [
            'customerKey' => $customer,
            'profile' => $profile,
        ]);
    }
    public function plans(): View { return $this->render('plans'); }
    public function planCreate(): View { return $this->render('plan_form', ['mode' => 'Create']); }
    public function planEdit(string $plan): View { return $this->render('plan_form', ['mode' => 'Edit', 'recordId' => $plan]); }
    public function subscriptions(): View { return $this->render('subscriptions'); }
    public function subscriptionShow(string $subscription): View { return $this->render('subscription_show', ['recordId' => $subscription]); }
    public function invoices(): View { return $this->render('invoices'); }
    public function invoiceShow(string $invoice): View { return $this->render('invoice_show', ['recordId' => $invoice]); }
    public function paymentAttempts(): View { return $this->render('payment_attempts'); }
    public function successfulPayments(): View { return $this->render('successful_payments'); }
    public function failedPayments(): View { return $this->render('failed_payments'); }
    public function partialPayments(): View { return $this->render('partial_payments'); }
    public function retryQueue(): View { return $this->render('retry_queue'); }
    public function paymentMethods(): View { return $this->render('payment_methods'); }
    public function mandates(): View { return $this->render('mandates'); }
    public function expiredCards(): View { return $this->render('expired_cards'); }
    public function dueToday(): View { return $this->render('due_today'); }
    public function overdue(): View { return $this->render('overdue'); }
    public function suspended(): View { return $this->render('suspended'); }
    public function recovered(): View { return $this->render('recovered'); }
    public function gateways(): View { return $this->render('gateways'); }
    public function webhooks(): View { return $this->render('webhooks'); }
    public function apiKeys(): View { return $this->render('api_keys'); }
    public function revenueReport(): View { return $this->render('revenue_report'); }
    public function recurringRevenueReport(): View { return $this->render('recurring_revenue_report'); }
    public function failedPaymentReport(): View { return $this->render('failed_payment_report'); }
    public function churnReport(): View { return $this->render('churn_report'); }
    public function settings(): View { return $this->render('settings'); }
    public function action(Request $request)
    {
        $actionKey = (string) $request->input('action', 'Action');
        $action = str_replace('_', ' ', $actionKey);
        $customerKey = (string) $request->input('customer_key', '');

        if ($actionKey === 'disable_billing' && $customerKey !== '') {
            $updated = $this->disableBillingForCustomer($customerKey);
            return back()->with('billing_admin_status', $updated > 0
                ? "Billing disabled for customer. {$updated} subscription(s) suspended."
                : 'No active subscriptions found to disable for this customer.');
        }

        return back()->with('billing_admin_status', "{$action} request received. This operation is ready to be connected to its backend workflow.");
    }

    private function render(string $key, array $extra = []): View
    {
        $data = $this->buildPage($key, $extra);
        return view('admin.billing.page', $data);
    }

    private function buildPage(string $key, array $extra = []): array
    {
        $plans = $this->plansData();
        $subscriptions = $this->subscriptionsData();
        $invoices = $this->invoicesData();
        $attempts = $this->attemptsData();
        $mandates = $this->mandatesData();
        $currency = $invoices->first()->currency ?? $plans->first()->currency ?? config('billing.currency', 'KES');
        $successful = $attempts->where('status', 'successful');
        $failed = $attempts->where('status', 'failed');
        $partialInvoices = $invoices->filter(fn ($invoice) => (float) data_get($invoice, 'amount_paid', 0) > 0 && (float) data_get($invoice, 'balance', 0) > 0);
        $overdueInvoices = $invoices->filter(fn ($invoice) => data_get($invoice, 'due_at') && Carbon::parse(data_get($invoice, 'due_at'))->isPast() && (float) data_get($invoice, 'balance', 0) > 0);
        $dueSubscriptions = $subscriptions->filter(fn ($subscription) => data_get($subscription, 'next_billing_at') && Carbon::parse(data_get($subscription, 'next_billing_at'))->isToday());
        $suspendedSubscriptions = $subscriptions->where('status', 'suspended');

        $pages = $this->pageDefinitions($currency, $plans, $subscriptions, $invoices, $attempts, $mandates, $successful, $failed, $partialInvoices, $overdueInvoices, $dueSubscriptions, $suspendedSubscriptions);
        $page = $pages[$key] ?? $pages['dashboard'];

        return array_merge([
            'page' => $page,
            'rows' => $page['rows'] ?? collect(),
            'summaryCards' => $page['summaryCards'] ?? [],
            'filters' => $page['filters'] ?? [],
            'actions' => $page['actions'] ?? [],
            'sections' => $page['sections'] ?? [],
            'formSections' => $page['formSections'] ?? [],
        ], $extra);
    }

    private function pageDefinitions(string $currency, Collection $plans, Collection $subscriptions, Collection $invoices, Collection $attempts, Collection $mandates, Collection $successful, Collection $failed, Collection $partialInvoices, Collection $overdueInvoices, Collection $dueSubscriptions, Collection $suspendedSubscriptions): array
    {
        $money = fn ($amount) => $currency.' '.number_format((float) $amount, 2);
        $monthCollected = $successful->filter(fn ($a) => data_get($a, 'attempted_at') && Carbon::parse(data_get($a, 'attempted_at'))->isCurrentMonth())->sum('successful_amount');
        $mrr = $subscriptions->where('status', 'active')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0));
        $customers = $subscriptions->groupBy(fn ($s) => data_get($s, 'customer_email') ?: data_get($s, 'customer_id') ?: data_get($s, 'customer_name'));
        $customerRows = $customers->map(function ($group) use ($money) {
            $first = $group->first();
            $customerKey = $this->customerKeyForSubscription($first);

            return [
                'Customer Name' => data_get($first, 'customer_name', 'Unknown customer'),
                'Email' => data_get($first, 'customer_email', 'Not provided'),
                'Phone' => data_get($first, 'customer_phone', 'Not provided'),
                'Source Module' => class_basename((string) data_get($first, 'billable_type', 'Core Billing')),
                'Active Subscriptions' => $group->where('status', 'active')->count(),
                'Outstanding Balance' => $money($group->flatMap->invoices->sum('balance')),
                'Default Payment Method' => data_get($first, 'card_brand') ? data_get($first, 'card_brand').' •••• '.data_get($first, 'card_last_four') : 'Not saved',
                'Status' => $group->contains('status', 'active') ? 'active' : data_get($first, 'status', 'inactive'),
                'Created Date' => optional(data_get($first, 'created_at'))->format('M d, Y') ?: '—',
                '__actions' => [
                    ['label' => 'View Customer', 'url' => route('admin.billing.customers.show', $customerKey), 'method' => 'get'],
                    ['label' => 'View Subscriptions', 'url' => route('admin.billing.subscriptions.index'), 'method' => 'get'],
                    ['label' => 'View Invoices', 'url' => route('admin.billing.invoices.index'), 'method' => 'get'],
                    ['label' => 'Disable Billing', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'disable_billing', 'customer_key' => $customerKey]],
                ],
            ];
        })->values();

        $invoiceRows = $invoices->map(function ($i) use ($money) {
            $invoiceId = data_get($i, 'id');
            $subscriptionId = data_get($i, 'billing_subscription_id');

            return [
                'Invoice Number' => data_get($i, 'invoice_number'),
                'Customer' => data_get($i, 'subscription.customer_name', '—'),
                'Subscription' => '#'.data_get($i, 'billing_subscription_id'),
                'Source Module' => class_basename((string) data_get($i, 'subscription.billable_type', 'Core Billing')),
                'Amount Due' => $money(data_get($i, 'amount_due')),
                'Amount Paid' => $money(data_get($i, 'amount_paid')),
                'Balance' => $money(data_get($i, 'balance')),
                'Status' => data_get($i, 'status'),
                'Due Date' => optional(data_get($i, 'due_at'))->format('M d, Y'),
                'Paid Date' => optional(data_get($i, 'paid_at'))->format('M d, Y') ?: '—',
                '__actions' => array_filter([
                    $invoiceId ? ['label' => 'View Invoice', 'url' => route('admin.billing.invoices.show', $invoiceId), 'method' => 'get'] : null,
                    ['label' => 'Retry Payment', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'retry_payment', 'invoice_id' => $invoiceId]],
                    ['label' => 'Send Reminder', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'send_reminder', 'invoice_id' => $invoiceId]],
                    ['label' => 'Mark Cancelled', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'mark_cancelled', 'invoice_id' => $invoiceId, 'subscription_id' => $subscriptionId]],
                ]),
            ];
        });
        $attemptRows = $attempts->map(fn ($a) => ['Date/Time' => optional(data_get($a, 'attempted_at'))->format('M d, Y H:i'), 'Customer' => data_get($a, 'subscription.customer_name', '—'), 'Invoice' => data_get($a, 'invoice.invoice_number', '—'), 'Attempt Type' => data_get($a, 'attempt_type'), 'Attempted Amount' => $money(data_get($a, 'attempted_amount')), 'Successful Amount' => $money(data_get($a, 'successful_amount')), 'Gateway' => data_get($a, 'provider_name', 'Demo Gateway'), 'Status' => data_get($a, 'status'), 'Failure Reason' => data_get($a, 'failure_reason', '—'), 'Provider Reference' => $this->mask((string) data_get($a, 'provider_reference', ''))]);
        $paymentMethodRows = $subscriptions
            ->filter(fn ($s) => $this->hasCardToken($s) || data_get($s, 'card_last_four'))
            ->map(fn ($s) => ['Customer' => data_get($s, 'customer_name'), 'Card Brand' => data_get($s, 'card_brand', 'Card'), 'Last Four' => data_get($s, 'card_last_four') ? '•••• '.data_get($s, 'card_last_four') : 'Tokenized', 'Expiry' => trim(data_get($s, 'card_exp_month', '--').'/'.data_get($s, 'card_exp_year', '----')), 'Gateway' => data_get($s, 'provider_name', 'Demo Gateway'), 'Verification Status' => data_get($s, 'card_verified_at') ? 'verified' : 'unverified', 'Default Method' => 'Yes', 'Status' => data_get($s, 'status') === 'cancelled' ? 'disabled' : 'active', 'Created Date' => optional(data_get($s, 'created_at'))->format('M d, Y')]);
        $subscriptionRows = $subscriptions->map(function ($s) use ($money) {
            $subscriptionId = data_get($s, 'id');
            $isSuspended = data_get($s, 'status') === 'suspended';

            return [
                'Subscription Number' => '#'.data_get($s, 'id'),
                'Customer' => data_get($s, 'customer_name'),
                'Plan' => data_get($s, 'plan.name', '—'),
                'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing')),
                'Amount' => $money(data_get($s, 'plan.price', 0)),
                'Billing Cycle' => data_get($s, 'plan.billing_cycle', '—'),
                'Status' => data_get($s, 'status'),
                'Next Billing Date' => optional(data_get($s, 'next_billing_at'))->format('M d, Y') ?: '—',
                'Last Billed Date' => optional(data_get($s, 'last_billed_at'))->format('M d, Y') ?: '—',
                'Outstanding Balance' => $money(data_get($s, 'invoices', collect())->sum('balance')),
                '__actions' => array_filter([
                    $subscriptionId ? ['label' => 'View Subscription', 'url' => route('admin.billing.subscriptions.show', $subscriptionId), 'method' => 'get'] : null,
                    ['label' => 'Retry Billing', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'retry_billing', 'subscription_id' => $subscriptionId]],
                    $subscriptionId ? [
                        'label' => $isSuspended ? 'Reactivate' : 'Suspend',
                        'url' => route($isSuspended ? 'admin.billing.subscriptions.reactivate' : 'admin.billing.subscriptions.suspend', $subscriptionId),
                        'method' => 'post',
                    ] : null,
                    $subscriptionId ? ['label' => 'Cancel', 'url' => route('admin.billing.subscriptions.cancel', $subscriptionId), 'method' => 'post'] : null,
                ]),
            ];
        });

        return [
            'dashboard' => ['title' => 'Dashboard', 'description' => 'Monitor recurring billing, collections, payment recovery, and revenue performance across every source module.', 'actions' => ['Run Billing Now', 'Retry Failed Payments', 'Export Report'], 'summaryCards' => [['Active Subscriptions', $subscriptions->where('status', 'active')->count()], ['Monthly Recurring Revenue', $money($mrr)], ['Total Collected This Month', $money($monthCollected)], ['Due Today', $dueSubscriptions->count()], ['Failed Payments', $failed->count()], ['Partial Payments', $partialInvoices->count()], ['Overdue Invoices', $overdueInvoices->count()], ['Suspended Accounts', $suspendedSubscriptions->count()], ['Recovery Rate', $failed->count() ? round(($successful->count() / max($attempts->count(), 1)) * 100, 1).'%' : '100%'], ['Churn Rate', $subscriptions->count() ? round(($subscriptions->where('status', 'cancelled')->count() / $subscriptions->count()) * 100, 1).'%' : '0%']], 'sections' => $this->dashboardSections($successful, $failed, $dueSubscriptions, $suspendedSubscriptions)],
            'customers' => $this->tablePage('Customers', 'Manage customers linked to recurring billing across all source modules.', ['Search customers', 'Status', 'Source Module', 'Has Outstanding Balance', 'Has Saved Card', 'Created Date Range'], $customerRows, 'No billing customers found.', ['View Customer', 'View Subscriptions', 'View Invoices', 'Disable Billing']),
            'plans' => $this->tablePage('Plans & Pricing', 'Define reusable billing products, pricing, cycles, grace periods, and partial collection rules.', ['Search plans', 'Active/Inactive', 'Billing Cycle', 'Currency', 'Source Module'], $plans->map(fn ($p) => ['Plan Name' => data_get($p, 'name'), 'Code' => 'PLAN-'.str_pad((string) data_get($p, 'id'), 4, '0', STR_PAD_LEFT), 'Price' => $money(data_get($p, 'price')), 'Currency' => data_get($p, 'currency'), 'Billing Cycle' => data_get($p, 'billing_cycle'), 'Trial Days' => '0', 'Grace Period' => config('billing.suspend_after_days_past_due', 7).' days', 'Active Subscriptions' => data_get($p, 'subscriptions_count', data_get($p, 'subscriptions', collect())->count()), 'Status' => data_get($p, 'is_active') ? 'active' : 'inactive']), 'No billing plans found.', ['Create Plan', 'Edit Plan', 'Deactivate Plan', 'View Subscriptions']),
            'plan_form' => ['title' => 'Plan Details', 'description' => 'Create or edit pricing terms for any recurring billing product.', 'actions' => ['Save Plan', 'Cancel'], 'formSections' => [['Plan Name', 'Plan Code', 'Description', 'Price', 'Currency', 'Billing Cycle', 'Billing Interval', 'Trial Days', 'Grace Period Days', 'Setup Fee', 'Tax Rate', 'Allow Partial Billing', 'Minimum Partial Amount', 'Status']]],
            'subscriptions' => $this->tablePage('Subscriptions', 'Track recurring agreements, billing schedules, balances, payment methods, and operational status.', ['Search subscriptions', 'Status', 'Plan', 'Source Module', 'Billing Cycle', 'Due Today', 'Past Due', 'Has Partial Balance'], $subscriptionRows, 'No recurring subscriptions found.', ['View Subscription', 'Retry Billing', 'Suspend', 'Reactivate', 'Cancel', 'Change Plan']),
            'invoices' => $this->tablePage('Invoices', 'Review generated invoices, balances, payment status, reminders, and source references.', ['Search invoices', 'Status', 'Due Date Range', 'Source Module', 'Has Balance', 'Overdue', 'Customer', 'Subscription'], $invoiceRows, 'No invoices found.', ['View Invoice', 'Retry Payment', 'Mark Cancelled', 'Download PDF', 'Send Reminder']),
            'payment_attempts' => $this->tablePage('All Payments / Attempts', 'Inspect verification attempts, full charges, partial charges, retries, and gateway responses.', ['Search attempts', 'Status', 'Attempt Type', 'Gateway', 'Date Range', 'Failure Reason', 'Amount Range'], $attemptRows, 'No payment attempts found.', ['View Attempt', 'View Invoice', 'View Subscription', 'Retry if Failed']),
            'successful_payments' => $this->tablePage('Successful Payments', 'Confirmed collections and receipts across all gateways and source modules.', ['Search payments', 'Gateway', 'Date Range', 'Source Module'], $attemptRows->where('Status', 'successful')->values(), 'No successful payments found.', ['View Receipt', 'View Invoice', 'Export'], [['Total Successful Today', $money($successful->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->sum('successful_amount'))], ['Total Successful This Month', $money($monthCollected)], ['Number of Successful Payments', $successful->count()], ['Average Payment Amount', $money($successful->avg('successful_amount'))]]),
            'failed_payments' => $this->tablePage('Failed Payments', 'Failures requiring recovery action. Only insufficient funds failures are eligible for partial fallback billing.', ['Search failures', 'Gateway', 'Failure Reason', 'Failure Category', 'Date Range'], $attemptRows->where('Status', 'failed')->values(), 'No failed payments found.', ['Retry Payment', 'Notify Customer', 'Mark Non-Recoverable', 'Suspend Subscription', 'View Attempts'], [['Failed Today', $failed->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->count()], ['Failed This Month', $failed->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isCurrentMonth())->count()], ['Recoverable Failures', $failed->where('failure_reason', 'insufficient_funds')->count()], ['Non-Recoverable Failures', $failed->whereIn('failure_reason', ['expired_card', 'invalid_card', 'suspected_fraud'])->count()]]),
            'partial_payments' => $this->tablePage('Partial Payments', 'Invoices with partial recovery and remaining balances scheduled for follow-up collection.', ['Search invoices', 'Customer', 'Status', 'Next Retry Date'], $partialInvoices->map(fn ($i) => ['Invoice Number' => data_get($i, 'invoice_number'), 'Customer' => data_get($i, 'subscription.customer_name', '—'), 'Original Amount' => $money(data_get($i, 'amount_due')), 'Amount Paid' => $money(data_get($i, 'amount_paid')), 'Balance' => $money(data_get($i, 'balance')), 'Recovery %' => (float) data_get($i, 'amount_due') > 0 ? round(((float) data_get($i, 'amount_paid') / (float) data_get($i, 'amount_due')) * 100, 1).'%' : '0%', 'Last Payment Date' => optional(data_get($i, 'updated_at'))->format('M d, Y'), 'Next Retry Date' => 'Policy based', 'Status' => data_get($i, 'status')])->values(), 'No partially paid invoices found.', ['Retry Balance', 'View Invoice', 'Send Balance Reminder', 'Suspend if Overdue'], [['Total Partial Collected', $money($partialInvoices->sum('amount_paid'))], ['Remaining Balance', $money($partialInvoices->sum('balance'))], ['Partially Paid Invoices', $partialInvoices->count()], ['Average Recovery %', $partialInvoices->count() ? round($partialInvoices->avg(fn ($i) => (float) data_get($i, 'amount_due') > 0 ? ((float) data_get($i, 'amount_paid') / (float) data_get($i, 'amount_due')) * 100 : 0), 1).'%' : '0%']]),
            'retry_queue' => $this->tablePage('Retry Queue', 'Scheduled recovery work for failed or partially collected balances.', ['Search queue', 'Retry Strategy', 'Status', 'Due Date'], $overdueInvoices->map(fn ($i) => ['Customer' => data_get($i, 'subscription.customer_name', '—'), 'Invoice' => data_get($i, 'invoice_number'), 'Balance' => $money(data_get($i, 'balance')), 'Last Attempt' => optional(data_get($i, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y H:i') ?: '—', 'Last Failure Reason' => data_get($i, 'paymentAttempts', collect())->last()?->failure_reason ?: '—', 'Retry Count Today' => data_get($i, 'paymentAttempts', collect())->filter(fn ($a) => data_get($a, 'attempted_at') && Carbon::parse(data_get($a, 'attempted_at'))->isToday())->count(), 'Next Retry At' => 'Policy based', 'Retry Strategy' => 'full_balance / partial_fallback', 'Status' => data_get($i, 'status')])->values(), 'No invoices are scheduled for retry.', ['Retry Now', 'Skip Retry', 'Pause Retries', 'View Subscription'], [['Due for Retry Today', $overdueInvoices->count()], ['Scheduled Retries', $overdueInvoices->count()], ['Blocked Retries', $failed->whereIn('failure_reason', ['expired_card', 'invalid_card'])->count()], ['Max Attempts Reached', 0]]),
            'payment_methods' => $this->tablePage('Saved Cards / Tokens', 'Tokenized payment methods only. Full card numbers and CVV are never displayed.', ['Search cards', 'Gateway', 'Card Brand', 'Expired', 'Expiring Soon', 'Verified/Unverified', 'Active/Disabled'], $paymentMethodRows->values(), 'No payment methods have been saved yet.', ['Set Default', 'Disable Method', 'Request Card Update', 'View Mandate']),
            'mandates' => $this->tablePage('Mandates / Authorizations', 'Customer consent records for recurring billing, retry policy, cancellation policy, and partial collections where enabled.', ['Search mandates', 'Status', 'Mandate Type', 'Accepted Date'], $mandates->map(fn ($m) => ['Customer' => data_get($m, 'subscription.customer_name', data_get($m, 'customer_email')), 'Subscription' => '#'.data_get($m, 'billing_subscription_id'), 'Mandate Type' => 'Recurring billing authorization', 'Accepted Date' => optional(data_get($m, 'accepted_at'))->format('M d, Y H:i'), 'IP Address' => data_get($m, 'ip_address', '—'), 'User Agent' => str(data_get($m, 'user_agent', '—'))->limit(40), 'Status' => 'accepted'])->values(), 'No mandates have been accepted yet.', ['View Mandate', 'Download PDF', 'Revoke Mandate', 'Re-send Authorization Link'], [], ['Customer authorized recurring billing', 'Customer authorized partial collections if enabled', 'Customer accepted retry policy', 'Customer accepted cancellation policy']),
            'expired_cards' => $this->tablePage('Expired Cards', 'Cards that are expired or approaching expiry and may block future collections.', ['Search cards', 'Gateway', 'Expiry Window', 'Customer'], collect(), 'No expired or soon-to-expire cards found.', ['Request Card Update', 'Disable Billing', 'View Customer', 'View Subscriptions'], [['Already Expired', 0], ['Expiring This Month', 0], ['Expiring Next Month', 0], ['Active Subscriptions Affected', 0]]),
            'due_today' => $this->tablePage('Due Today', 'Subscriptions scheduled for collection today.', ['Search subscriptions', 'Plan', 'Gateway', 'Status'], $dueSubscriptions->map(fn ($s) => ['Subscription' => '#'.data_get($s, 'id'), 'Customer' => data_get($s, 'customer_name'), 'Plan' => data_get($s, 'plan.name', '—'), 'Amount Due' => $money(data_get($s, 'plan.price', 0)), 'Payment Method' => data_get($s, 'card_last_four') ? data_get($s, 'card_brand').' •••• '.data_get($s, 'card_last_four') : 'Not saved', 'Last Payment Status' => data_get($s, 'paymentAttempts', collect())->last()?->status ?: '—', 'Scheduled Billing Time' => optional(data_get($s, 'next_billing_at'))->format('H:i'), 'Status' => data_get($s, 'status')])->values(), 'No subscriptions are due for billing today.', ['Bill Now', 'Skip Today', 'View Subscription'], [['Due Today Count', $dueSubscriptions->count()], ['Amount Due Today', $money($dueSubscriptions->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))], ['Already Collected', $money(0)], ['Pending Collection', $money($dueSubscriptions->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))]]),
            'overdue' => $this->tablePage('Overdue Invoices', 'Balances past due date requiring reminders, retries, or suspension workflows.', ['Search invoices', 'Days Overdue', 'Customer', 'Subscription Status'], $overdueInvoices->map(fn ($i) => ['Invoice' => data_get($i, 'invoice_number'), 'Customer' => data_get($i, 'subscription.customer_name', '—'), 'Amount Due' => $money(data_get($i, 'amount_due')), 'Amount Paid' => $money(data_get($i, 'amount_paid')), 'Balance' => $money(data_get($i, 'balance')), 'Days Overdue' => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()), 'Last Attempt' => optional(data_get($i, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y') ?: '—', 'Subscription Status' => data_get($i, 'subscription.status', '—')])->values(), 'No overdue invoices found.', ['Retry Payment', 'Send Reminder', 'Suspend Subscription', 'View Invoice'], [['Total Overdue Amount', $money($overdueInvoices->sum('balance'))], ['Overdue Customers', $overdueInvoices->pluck('subscription.customer_email')->unique()->count()], ['1-7 Days Overdue', $overdueInvoices->filter(fn ($i) => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()) <= 7)->count()], ['8+ Days Overdue', $overdueInvoices->filter(fn ($i) => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()) >= 8)->count()]]),
            'suspended' => $this->tablePage('Suspended Accounts', 'Subscriptions suspended after unresolved balances or billing policy violations.', ['Search accounts', 'Source Module', 'Reason', 'Date Range'], $suspendedSubscriptions->map(fn ($s) => ['Customer' => data_get($s, 'customer_name'), 'Subscription' => '#'.data_get($s, 'id'), 'Reason' => 'Past due billing balance', 'Suspended Date' => optional(data_get($s, 'updated_at'))->format('M d, Y'), 'Outstanding Balance' => $money(data_get($s, 'invoices', collect())->sum('balance')), 'Last Payment Attempt' => optional(data_get($s, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y') ?: '—', 'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing'))])->values(), 'No suspended accounts found.', ['Retry Balance', 'Reactivate', 'Write Note', 'View Subscription'], [['Suspended Accounts', $suspendedSubscriptions->count()], ['Suspended Balance', $money($suspendedSubscriptions->sum(fn ($s) => data_get($s, 'invoices', collect())->sum('balance')))], ['Recoverable Suspensions', $suspendedSubscriptions->count()], ['Recovered This Month', 0]]),
            'recovered' => $this->tablePage('Recovered Payments', 'Payments recovered after earlier failures through retries, partial collections, manual payments, or card updates.', ['Search recoveries', 'Recovery Method', 'Gateway', 'Date Range'], collect(), 'No recovered payments found.', [], [['Recovered Today', $money(0)], ['Recovered This Month', $money(0)], ['Recovery Rate', '0%'], ['Average Days to Recover', '0']]),
            'gateways' => $this->tablePage('Payment Gateways', 'Configure gateway capabilities, modes, webhook support, and recurring collection settings.', ['Search gateways', 'Status', 'Mode', 'Capability'], collect(['Demo Gateway', 'DPO', 'Flutterwave', 'Pesapal', 'Paystack', 'Stripe', 'Custom Gateway'])->map(fn ($g) => ['Gateway Name' => $g, 'Status' => $g === 'Demo Gateway' ? 'enabled' : 'available', 'Mode' => config('app.env') === 'production' ? 'live' : 'test', 'Supports Tokenization' => 'Yes', 'Supports Recurring Billing' => 'Yes', 'Supports Webhooks' => 'Yes', 'Supports Partial Collection' => 'Yes', 'Last Health Check' => 'Not checked'])->values(), 'No gateways configured.', ['Configure', 'Test Connection', 'Enable/Disable', 'View Webhook Logs'], [], ['Public Key: pk_••••••••', 'Secret Key: sk_••••••••', 'Webhook Secret: whsec_••••••••', 'Merchant ID', 'Environment', 'Default Gateway']),
            'webhooks' => $this->tablePage('Webhooks', 'Masked gateway webhook processing logs and replay controls.', ['Search webhooks', 'Gateway', 'Event Type', 'Processing Status', 'Date Range'], collect(), 'No webhook logs found.', ['View Payload', 'Reprocess', 'Mark Ignored'], [['Webhooks Today', 0], ['Successful Processing', 0], ['Failed Processing', 0], ['Duplicate Ignored', 0]]),
            'api_keys' => $this->tablePage('API Keys', 'Manage masked API keys for external systems integrating with the billing engine.', ['Search API keys', 'Client/System', 'Permissions', 'Status'], collect(), 'No API keys have been created yet.', ['Create API Key', 'Revoke', 'Regenerate', 'View Usage Logs'], [], ['create_customer', 'create_subscription', 'create_invoice', 'read_invoice', 'charge_payment_method', 'cancel_subscription', 'webhook_receive']),
            'revenue_report' => $this->reportPage('Revenue Report', 'Analyze collected, outstanding, failed, and recovered revenue.', $money($successful->sum('successful_amount')), [['Total Revenue', $money($successful->sum('successful_amount'))], ['Revenue This Month', $money($monthCollected)], ['Revenue Today', $money($successful->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->sum('successful_amount'))], ['Outstanding Balance', $money($invoices->sum('balance'))], ['Failed Revenue', $money($failed->sum('attempted_amount'))], ['Recovered Revenue', $money(0)]], ['Revenue by month', 'Revenue by source module', 'Revenue by gateway', 'Paid vs unpaid invoices']),
            'recurring_revenue_report' => $this->reportPage('MRR / ARR', 'Recurring revenue metrics, movement, retention, and subscription growth.', $money($mrr), [['MRR', $money($mrr)], ['ARR', $money($mrr * 12)], ['New MRR', $money($mrr)], ['Expansion MRR', $money(0)], ['Contraction MRR', $money(0)], ['Churned MRR', $money(0)], ['Net Revenue Retention', '100%']], ['MRR trend', 'ARR trend', 'Subscription growth']),
            'failed_payment_report' => $this->reportPage('Failed Payment Report', 'Failure analytics by reason, gateway, customer, and recoverability.', $money($failed->sum('attempted_amount')), [['Failure Rate', $attempts->count() ? round(($failed->count() / $attempts->count()) * 100, 1).'%' : '0%'], ['Failed Amount', $money($failed->sum('attempted_amount'))], ['Recoverable Amount', $money($failed->where('failure_reason', 'insufficient_funds')->sum('attempted_amount'))], ['Non-Recoverable Amount', $money($failed->whereIn('failure_reason', ['expired_card', 'invalid_card'])->sum('attempted_amount'))], ['Recovery Rate', '0%']], ['Failed payments by reason', 'Failed payments by gateway', 'Failed payments over time']),
            'churn_report' => $this->tablePage('Churn Report', 'Subscription cancellations, lost recurring revenue, voluntary churn, and involuntary suspensions.', ['Search churn', 'Plan', 'Source Module', 'Date Range'], $subscriptions->where('status', 'cancelled')->map(fn ($s) => ['Customer' => data_get($s, 'customer_name'), 'Subscription' => '#'.data_get($s, 'id'), 'Plan' => data_get($s, 'plan.name', '—'), 'Cancelled Date' => optional(data_get($s, 'cancelled_at'))->format('M d, Y') ?: '—', 'Cancellation Reason' => 'Not captured', 'Lost MRR' => $money(data_get($s, 'plan.price', 0)), 'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing'))])->values(), 'No churned subscriptions found.', ['View Subscription'], [['Cancelled Subscriptions', $subscriptions->where('status', 'cancelled')->count()], ['Churn Rate', $subscriptions->count() ? round(($subscriptions->where('status', 'cancelled')->count() / $subscriptions->count()) * 100, 1).'%' : '0%'], ['Revenue Lost', $money($subscriptions->where('status', 'cancelled')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))], ['Voluntary Cancellations', $subscriptions->where('status', 'cancelled')->count()], ['Involuntary Suspensions', $suspendedSubscriptions->count()]], ['Churn trend', 'Churn by plan', 'Churn by source module', 'Voluntary vs involuntary churn']),
            'settings' => ['title' => 'Settings', 'description' => 'Configure global billing behavior, partial collection, retry policies, mandates, gateways, and notifications.', 'actions' => ['Save Settings', 'Reset Defaults'], 'formSections' => [['General Billing', 'Default Currency', 'Default Billing Time', 'Invoice Prefix', 'Tax Enabled', 'Default Tax Rate', 'Grace Period Days'], ['Partial Billing', 'Enable Partial Billing', 'Minimum Partial Amount', 'Fallback Percentages', 'Fixed Fallback Amounts', 'Maximum Daily Attempts', 'Retry Gap Hours'], ['Retry Policy', 'Retry Failed Payments', 'Retry Schedule', 'Suspend After Days Past Due', 'Stop Retry on Expired Card', 'Stop Retry on Invalid Card'], ['Mandate Settings', 'Require Mandate Acceptance', 'Mandate Text', 'Allow Partial Collection Consent', 'Cancellation Policy Text'], ['Gateway Settings', 'Default Gateway', 'Test Mode', 'Webhook Signature Required'], ['Notifications', 'Send Payment Success Email', 'Send Failed Payment Email', 'Send Partial Payment SMS placeholder', 'Send Card Expiry Reminder', 'Send Suspension Notice']]],
            'subscription_show' => ['title' => 'Subscription Details', 'description' => 'Subscription, customer, plan, status, schedule, mandate, invoices, attempts, linked business record, and activity timeline.', 'actions' => ['Charge Now', 'Retry Balance', 'Suspend', 'Reactivate', 'Cancel Subscription', 'Update Payment Method'], 'sections' => $this->detailSections(['Subscription details', 'Customer details', 'Plan details', 'Current status', 'Next billing date', 'Default payment method', 'Accepted mandate', 'Invoice history', 'Payment attempts', 'Failed attempts', 'Linked business record', 'Activity timeline'])],
            'invoice_show' => ['title' => 'Invoice Details', 'description' => 'Invoice summary, customer, subscription, billing period, line items, attempts, partial payments, balance, status timeline, and source reference.', 'actions' => ['Retry Payment', 'Send Reminder', 'Download PDF'], 'sections' => $this->detailSections(['Invoice summary', 'Customer', 'Subscription', 'Billing period', 'Line items', 'Payment attempts', 'Partial payments', 'Balance remaining', 'Status timeline', 'Linked source module reference'])],
        ];
    }

    private function tablePage(string $title, string $description, array $filters, Collection $rows, string $empty, array $actions = [], array $summaryCards = [], array $sections = []): array
    {
        return compact('title', 'description', 'filters', 'rows', 'empty', 'actions', 'summaryCards', 'sections') + ['columns' => $this->columnsFor($title)];
    }

    private function columnsFor(string $title): array
    {
        return [
            'Customers' => ['Customer Name', 'Email', 'Phone', 'Source Module', 'Active Subscriptions', 'Outstanding Balance', 'Default Payment Method', 'Status', 'Created Date'],
            'Plans & Pricing' => ['Plan Name', 'Code', 'Price', 'Currency', 'Billing Cycle', 'Trial Days', 'Grace Period', 'Active Subscriptions', 'Status'],
            'Subscriptions' => ['Subscription Number', 'Customer', 'Plan', 'Source Module', 'Amount', 'Billing Cycle', 'Status', 'Next Billing Date', 'Last Billed Date', 'Outstanding Balance'],
            'Invoices' => ['Invoice Number', 'Customer', 'Subscription', 'Source Module', 'Amount Due', 'Amount Paid', 'Balance', 'Status', 'Due Date', 'Paid Date'],
            'All Payments / Attempts' => ['Date/Time', 'Customer', 'Invoice', 'Attempt Type', 'Attempted Amount', 'Successful Amount', 'Gateway', 'Status', 'Failure Reason', 'Provider Reference'],
            'Successful Payments' => ['Date', 'Customer', 'Invoice', 'Amount Paid', 'Gateway', 'Provider Reference', 'Source Module'],
            'Failed Payments' => ['Date', 'Customer', 'Invoice', 'Attempted Amount', 'Gateway', 'Failure Reason', 'Failure Category', 'Retry Count', 'Next Retry At'],
            'Partial Payments' => ['Invoice Number', 'Customer', 'Original Amount', 'Amount Paid', 'Balance', 'Recovery %', 'Last Payment Date', 'Next Retry Date', 'Status'],
            'Retry Queue' => ['Customer', 'Invoice', 'Balance', 'Last Attempt', 'Last Failure Reason', 'Retry Count Today', 'Next Retry At', 'Retry Strategy', 'Status'],
            'Saved Cards / Tokens' => ['Customer', 'Card Brand', 'Last Four', 'Expiry', 'Gateway', 'Verification Status', 'Default Method', 'Status', 'Created Date'],
            'Mandates / Authorizations' => ['Customer', 'Subscription', 'Mandate Type', 'Accepted Date', 'IP Address', 'User Agent', 'Status'],
            'Expired Cards' => ['Customer', 'Card Brand', 'Last Four', 'Expiry', 'Active Subscriptions', 'Outstanding Balance', 'Last Successful Payment'],
            'Due Today' => ['Subscription', 'Customer', 'Plan', 'Amount Due', 'Payment Method', 'Last Payment Status', 'Scheduled Billing Time', 'Status'],
            'Overdue Invoices' => ['Invoice', 'Customer', 'Amount Due', 'Amount Paid', 'Balance', 'Days Overdue', 'Last Attempt', 'Subscription Status'],
            'Suspended Accounts' => ['Customer', 'Subscription', 'Reason', 'Suspended Date', 'Outstanding Balance', 'Last Payment Attempt', 'Source Module'],
            'Recovered Payments' => ['Customer', 'Invoice', 'Failed Amount', 'Recovered Amount', 'Failed Date', 'Recovered Date', 'Days to Recover', 'Recovery Method'],
            'Payment Gateways' => ['Gateway Name', 'Status', 'Mode', 'Supports Tokenization', 'Supports Recurring Billing', 'Supports Webhooks', 'Supports Partial Collection', 'Last Health Check'],
            'Webhooks' => ['Date', 'Gateway', 'Event Type', 'Provider Reference', 'Processing Status', 'Related Invoice', 'Related Subscription', 'Error Message'],
            'API Keys' => ['Key Name', 'Client/System', 'Permissions', 'Last Used', 'Status', 'Created Date'],
            'Churn Report' => ['Customer', 'Subscription', 'Plan', 'Cancelled Date', 'Cancellation Reason', 'Lost MRR', 'Source Module'],
        ][$title] ?? ['Metric', 'Value', 'Status'];
    }

    private function reportPage(string $title, string $description, string $primaryValue, array $summaryCards, array $charts): array
    {
        return ['title' => $title, 'description' => $description, 'summaryCards' => $summaryCards, 'filters' => ['Date Range', 'Source Module', 'Gateway', 'Plan', 'Currency'], 'actions' => ['Export CSV', 'Export PDF'], 'sections' => array_merge($charts, ['Revenue breakdown by plan', 'Revenue breakdown by source module', 'Revenue breakdown by currency']), 'rows' => collect([['Metric' => 'Primary total', 'Value' => $primaryValue, 'Status' => 'Current period']]), 'empty' => 'No report data found.'];
    }

    private function dashboardSections(Collection $successful, Collection $failed, Collection $dueSubscriptions, Collection $suspendedSubscriptions): array
    {
        return ['Revenue trend placeholder chart', 'Recent successful payments: '.$successful->take(5)->count().' records', 'Failed payments needing attention: '.$failed->take(5)->count().' records', 'Subscriptions due for billing today: '.$dueSubscriptions->count(), 'Recently suspended accounts: '.$suspendedSubscriptions->take(5)->count().' records', 'Gateway health summary: Demo Gateway ready'];
    }

    private function detailSections(array $labels): array
    {
        return $labels;
    }

    private function plansData(): Collection
    {
        if (! Schema::hasTable('billing_plans')) { return collect(); }
        return BillingPlan::withCount('subscriptions')->latest()->get();
    }

    private function subscriptionsData(): Collection
    {
        if (! Schema::hasTable('billing_subscriptions')) { return collect(); }
        return BillingSubscription::with(['plan', 'invoices.paymentAttempts', 'paymentAttempts', 'mandate'])->latest()->get();
    }

    private function invoicesData(): Collection
    {
        if (! Schema::hasTable('billing_invoices')) { return collect(); }
        return BillingInvoice::with(['subscription.plan', 'paymentAttempts'])->latest()->get();
    }

    private function attemptsData(): Collection
    {
        if (! Schema::hasTable('billing_payment_attempts')) { return collect(); }
        return BillingPaymentAttempt::with(['subscription.plan', 'invoice'])->latest('attempted_at')->get();
    }

    private function mandatesData(): Collection
    {
        if (! Schema::hasTable('billing_payment_mandates')) { return collect(); }
        return BillingPaymentMandate::with('subscription.plan')->latest('accepted_at')->get();
    }

    private function mask(string $value): string
    {
        if ($value === '') { return '—'; }
        return str($value)->limit(4, '').'••••'.str($value)->substr(-4);
    }

    private function hasCardToken(BillingSubscription $subscription): bool
    {
        // Some historical rows may contain plaintext in encrypted columns.
        // Accessing casted values would throw DecryptException and break the admin UI.
        $rawToken = (string) data_get($subscription->getAttributes(), 'provider_card_token', '');
        if ($rawToken !== '') {
            return true;
        }

        try {
            return (string) data_get($subscription, 'provider_card_token', '') !== '';
        } catch (DecryptException) {
            return false;
        }
    }

    private function customerKeyForSubscription(BillingSubscription $subscription): string
    {
        return $this->customerKeyFromParts(
            (string) data_get($subscription, 'customer_email', ''),
            (string) data_get($subscription, 'customer_id', ''),
            (string) data_get($subscription, 'customer_name', '')
        );
    }

    private function customerKeyFromParts(string $email, string $customerId, string $name): string
    {
        if ($email !== '') {
            return 'email:'.strtolower($email);
        }
        if ($customerId !== '') {
            return 'id:'.$customerId;
        }
        return 'name:'.strtolower(trim($name));
    }

    private function subscriptionsForCustomerKey(Collection $subscriptions, string $customerKey): Collection
    {
        return $subscriptions->filter(function (BillingSubscription $subscription) use ($customerKey) {
            return $this->customerKeyForSubscription($subscription) === $customerKey;
        })->values();
    }

    private function disableBillingForCustomer(string $customerKey): int
    {
        if (! Schema::hasTable('billing_subscriptions')) {
            return 0;
        }

        $subscriptions = $this->subscriptionsData();
        $targetIds = $this->subscriptionsForCustomerKey($subscriptions, $customerKey)
            ->where('status', '!=', 'cancelled')
            ->pluck('id')
            ->values();

        if ($targetIds->isEmpty()) {
            return 0;
        }

        return BillingSubscription::whereIn('id', $targetIds)->update(['status' => 'suspended']);
    }

    private function customerProfileData(Collection $customerSubscriptions): array
    {
        $first = $customerSubscriptions->first();
        $invoices = $customerSubscriptions->flatMap(fn ($s) => data_get($s, 'invoices', collect()))->sortByDesc('created_at')->values();
        $attempts = $customerSubscriptions->flatMap(fn ($s) => data_get($s, 'paymentAttempts', collect()))->sortByDesc('attempted_at')->values();
        $mandates = $customerSubscriptions->flatMap(function ($s) {
            $mandate = data_get($s, 'mandate');
            return $mandate ? collect([$mandate]) : collect();
        })->values();
        $subscriptionIds = $customerSubscriptions->pluck('id')->filter()->values();
        $paymentMethods = collect();

        if (Schema::hasTable('billing_payment_methods') && $subscriptionIds->isNotEmpty()) {
            $paymentMethods = BillingPaymentMethod::whereIn('billing_subscription_id', $subscriptionIds)->latest()->get();
        }

        $outstandingBalance = (float) $invoices->sum('balance');
        $currency = $invoices->first()->currency ?? data_get($first, 'plan.currency') ?? config('billing.currency', 'KES');
        $money = fn ($amount) => $currency.' '.number_format((float) $amount, 2);

        return [
            'customer' => [
                'name' => data_get($first, 'customer_name', 'Unknown customer'),
                'email' => data_get($first, 'customer_email', 'Not provided'),
                'phone' => data_get($first, 'customer_phone', 'Not provided'),
                'status' => $customerSubscriptions->contains('status', 'active') ? 'active' : 'inactive',
                'source_module' => class_basename((string) data_get($first, 'billable_type', 'Core Billing')),
                'created_date' => optional(data_get($first, 'created_at'))->format('M d, Y') ?: '—',
                'outstanding_balance' => $money($outstandingBalance),
            ],
            'summary' => [
                ['Active Subscriptions', $customerSubscriptions->where('status', 'active')->count()],
                ['Outstanding Balance', $money($outstandingBalance)],
                ['Invoices', $invoices->count()],
                ['Payment Attempts', $attempts->count()],
            ],
            'subscriptions' => $customerSubscriptions->map(fn ($s) => [
                'Subscription' => '#'.data_get($s, 'id'),
                'Plan' => data_get($s, 'plan.name', '—'),
                'Status' => data_get($s, 'status', '—'),
                'Amount' => $money((float) data_get($s, 'plan.price', 0)),
                'Next Billing' => optional(data_get($s, 'next_billing_at'))->format('M d, Y') ?: '—',
            ])->values(),
            'invoices' => $invoices->map(fn ($i) => [
                'Invoice' => data_get($i, 'invoice_number', '—'),
                'Amount Due' => $money((float) data_get($i, 'amount_due', 0)),
                'Amount Paid' => $money((float) data_get($i, 'amount_paid', 0)),
                'Balance' => $money((float) data_get($i, 'balance', 0)),
                'Status' => data_get($i, 'status', '—'),
                'Due Date' => optional(data_get($i, 'due_at'))->format('M d, Y') ?: '—',
            ])->values(),
            'payment_methods' => $paymentMethods->map(fn ($m) => [
                'Gateway' => data_get($m, 'provider_name', '—'),
                'Card' => trim((string) data_get($m, 'card_brand', 'Card').' •••• '.(string) data_get($m, 'card_last_four', '')),
                'Expiry' => trim((string) data_get($m, 'card_exp_month', '--').'/'.(string) data_get($m, 'card_exp_year', '----')),
                'Default' => data_get($m, 'is_default') ? 'Yes' : 'No',
                'Status' => data_get($m, 'status', 'active'),
            ])->values(),
            'mandates' => $mandates->map(fn ($m) => [
                'Accepted Date' => optional(data_get($m, 'accepted_at'))->format('M d, Y H:i') ?: '—',
                'IP Address' => data_get($m, 'ip_address', '—'),
                'User Agent' => str((string) data_get($m, 'user_agent', '—'))->limit(70),
                'Mandate' => str((string) data_get($m, 'mandate_text', 'Recurring billing authorization'))->limit(90),
            ])->values(),
            'attempts' => $attempts->take(20)->map(fn ($a) => [
                'Date' => optional(data_get($a, 'attempted_at'))->format('M d, Y H:i') ?: '—',
                'Type' => data_get($a, 'attempt_type', '—'),
                'Attempted' => $money((float) data_get($a, 'attempted_amount', 0)),
                'Successful' => $money((float) data_get($a, 'successful_amount', 0)),
                'Status' => data_get($a, 'status', '—'),
                'Reason' => data_get($a, 'failure_reason', '—'),
            ])->values(),
            'timeline' => collect([
                'Customer profile created in billing engine.',
                'Mandate and payment method events appear here as activity is captured.',
                'Suspension, retry, and recovery events are shown for support audit trails.',
            ]),
        ];
    }
}
