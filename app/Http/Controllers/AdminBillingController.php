<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Models\BillingPaymentMethod;
use App\Models\BillingPaymentMandate;
use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use App\Services\RecurringBillingService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminBillingController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.billing.dashboard', $this->buildDashboardPayload());
    }
    public function customers(): View { return $this->render('customers'); }
    public function customerShow(string $customer): View|RedirectResponse
    {
        $customerKey = $this->resolveCustomerKey($customer);

        if ($customerKey === null) {
            throw new NotFoundHttpException('Customer not found.');
        }

        if (str_contains($customer, ':')) {
            return redirect()->route('admin.billing.customers.show', [
                'customer' => $this->customerPublicId($customerKey),
            ], 301);
        }

        $subscriptions = $this->subscriptionsData();
        $customerSubscriptions = $this->subscriptionsForCustomerKey($subscriptions, $customerKey);

        if ($customerSubscriptions->isEmpty()) {
            throw new NotFoundHttpException('Customer not found.');
        }

        $profile = $this->customerProfileData($customerSubscriptions);

        return view('admin.billing.customers.show', [
            'customerKey' => $customerKey,
            'profile' => $profile,
        ]);
    }
    public function plans(): View { return $this->render('plans'); }

    public function planCreate(): View
    {
        return view('billing.plans.create');
    }

    public function planEdit(BillingPlan $plan): View
    {
        return view('billing.plans.edit', ['plan' => $plan]);
    }
    public function subscriptions(): View { return $this->render('subscriptions'); }
    public function subscriptionShow(string $subscription): View { return $this->render('subscription_show', ['recordId' => $subscription]); }
    public function invoices(): View { return $this->render('invoices'); }
    public function invoiceShow(string $invoice): View { return $this->render('invoice_show', ['recordId' => $invoice]); }
    public function payments(): View { return $this->render('payments'); }
    public function paymentMethods(): View { return $this->render('payment_methods'); }
    public function collections(): View { return $this->render('collections'); }
    public function integrations(): View { return $this->render('integrations'); }
    public function reports(): View { return $this->render('reports'); }
    public function action(Request $request, RecurringBillingService $billingService): RedirectResponse
    {
        $actionKey = strtolower(str_replace(' ', '_', (string) $request->input('action', '')));
        $customerKeyParam = (string) $request->input('customer_key', '');
        $customerKey = $this->resolveCustomerKey($customerKeyParam) ?? $customerKeyParam;

        if ($actionKey === 'disable_billing' && $customerKey !== '') {
            $updated = $this->disableBillingForCustomer($customerKey);

            return back()->with('billing_admin_status', $updated > 0
                ? "Billing disabled for customer. {$updated} subscription(s) suspended."
                : 'No active subscriptions found to disable for this customer.');
        }

        if ($actionKey === 'run_billing') {
            Artisan::call('billing:bill-due-subscriptions');

            return back()->with('billing_admin_status', 'Billing run completed for all due subscriptions.');
        }

        if ($actionKey === 'run_partial_retries' || $actionKey === 'retry_failed_payments') {
            Artisan::call('billing:retry-partial-balances');

            return back()->with('billing_admin_status', 'Partial balance retry run completed.');
        }

        if ($actionKey === 'retry_billing' && $request->filled('subscription_id')) {
            $subscription = BillingSubscription::with('plan')->find($request->integer('subscription_id'));
            if ($subscription) {
                $result = $billingService->billSubscription($subscription, true);
                $message = $result['full_payment_successful']
                    ? 'Subscription billed successfully.'
                    : ($result['partial_payment_successful']
                        ? 'Partial payment collected for this subscription.'
                        : 'Billing attempt finished with no successful collection.');

                return back()->with('billing_admin_status', $message);
            }
        }

        if ($actionKey === 'retry_payment' && $request->filled('invoice_id')) {
            $invoice = BillingInvoice::with('subscription.plan')->find($request->integer('invoice_id'));
            if ($invoice?->subscription) {
                $result = $billingService->billSubscription($invoice->subscription, true);
                $message = $result['full_payment_successful']
                    ? 'Invoice payment collected successfully.'
                    : ($result['partial_payment_successful']
                        ? 'Partial payment collected for this invoice.'
                        : 'Payment retry finished with no successful collection.');

                return back()->with('billing_admin_status', $message);
            }
        }

        return back()->with('billing_admin_status', 'Action could not be completed. Check that the record still exists and try again.');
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
        $rows = collect($page['rows'] ?? [])
            ->map(fn ($row) => $this->attachFilterMetaToRow(is_array($row) ? $row : (array) $row))
            ->values();
        $filterDefinitions = $this->resolveFilterDefinitions($page['filters'] ?? [], $rows);

        return array_merge([
            'page' => $page,
            'rows' => $rows,
            'summaryCards' => $page['summaryCards'] ?? [],
            'filters' => $filterDefinitions,
            'filterPayload' => $this->filterPayloadForView($filterDefinitions),
            'actions' => $page['actions'] ?? [],
            'sections' => $page['sections'] ?? [],
            'formSections' => $page['formSections'] ?? [],
            'pageTabs' => $page['pageTabs'] ?? [],
            'activeView' => $page['activeView'] ?? null,
            'tabRoute' => $page['tabRoute'] ?? null,
        ], $extra);
    }

    private function pageDefinitions(string $currency, Collection $plans, Collection $subscriptions, Collection $invoices, Collection $attempts, Collection $mandates, Collection $successful, Collection $failed, Collection $partialInvoices, Collection $overdueInvoices, Collection $dueSubscriptions, Collection $suspendedSubscriptions): array
    {
        $customerFilterParam = (string) request()->query('customer', '');
        $customerFilter = $customerFilterParam !== ''
            ? ($this->resolveCustomerKey($customerFilterParam) ?? $customerFilterParam)
            : '';
        $subscriptionsForRows = $customerFilter !== ''
            ? $this->subscriptionsForCustomerKey($subscriptions, $customerFilter)
            : $subscriptions;
        $invoicesForRows = $customerFilter !== ''
            ? $invoices->filter(function ($invoice) use ($subscriptions, $customerFilter) {
                $subscription = $subscriptions->firstWhere('id', data_get($invoice, 'billing_subscription_id'));

                return $subscription && $this->customerKeyForSubscription($subscription) === $customerFilter;
            })
            : $invoices;

        $money = fn ($amount) => $currency.' '.number_format((float) $amount, 2);
        $monthCollected = $successful->filter(fn ($a) => data_get($a, 'attempted_at') && Carbon::parse(data_get($a, 'attempted_at'))->isCurrentMonth())->sum('successful_amount');
        $mrr = $subscriptions->where('status', 'active')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0));
        $customers = $subscriptions->groupBy(fn ($s) => data_get($s, 'customer_email') ?: data_get($s, 'customer_id') ?: data_get($s, 'customer_name'));
        $customerRows = $customers->map(function ($group) use ($money) {
            $first = $group->first();
            $customerKey = $this->customerKeyForSubscription($first);
            $outstanding = (float) $group->flatMap->invoices->sum('balance');
            $hasCard = $this->hasCardToken($first) || data_get($first, 'card_last_four');

            return [
                'Customer Name' => data_get($first, 'customer_name', 'Unknown customer'),
                'Email' => data_get($first, 'customer_email', 'Not provided'),
                'Phone' => data_get($first, 'customer_phone', 'Not provided'),
                'Source Module' => class_basename((string) data_get($first, 'billable_type', 'Core Billing')),
                'Active Subscriptions' => $group->where('status', 'active')->count(),
                'Outstanding Balance' => $money($outstanding),
                'Default Payment Method' => data_get($first, 'card_brand') ? data_get($first, 'card_brand').' •••• '.data_get($first, 'card_last_four') : 'Not saved',
                'Status' => $group->contains('status', 'active') ? 'active' : data_get($first, 'status', 'inactive'),
                'Created Date' => optional(data_get($first, 'created_at'))->format('M d, Y') ?: '—',
                '__filter_meta' => [
                    'created_at' => optional(data_get($first, 'created_at'))->toDateString() ?? '',
                    'has_outstanding_balance' => $outstanding > 0 ? 'Yes' : 'No',
                    'has_saved_card' => $hasCard ? 'Yes' : 'No',
                ],
                '__view_url' => $this->customerShowUrl($customerKey),
                '__actions' => [
                    ['label' => 'View Customer', 'url' => $this->customerShowUrl($customerKey), 'method' => 'get'],
                    ['label' => 'View Subscriptions', 'url' => route('admin.billing.subscriptions.index', ['customer' => $this->customerPublicId($customerKey)]), 'method' => 'get'],
                    ['label' => 'View Invoices', 'url' => route('admin.billing.invoices.index', ['customer' => $this->customerPublicId($customerKey)]), 'method' => 'get'],
                    ['label' => 'Disable Billing', 'url' => route('admin.billing.actions.run'), 'method' => 'post', 'payload' => ['action' => 'disable_billing', 'customer_key' => $this->customerPublicId($customerKey)]],
                ],
            ];
        })->values();

        $invoiceRows = $invoicesForRows->map(function ($i) use ($money) {
            $invoiceId = data_get($i, 'id');
            $subscriptionId = data_get($i, 'billing_subscription_id');
            $balance = (float) data_get($i, 'balance');
            $dueAt = data_get($i, 'due_at');

            return [
                'Invoice Number' => data_get($i, 'invoice_number'),
                'Customer' => data_get($i, 'subscription.customer_name', '—'),
                'Subscription' => '#'.data_get($i, 'billing_subscription_id'),
                'Source Module' => class_basename((string) data_get($i, 'subscription.billable_type', 'Core Billing')),
                'Amount Due' => $money(data_get($i, 'amount_due')),
                'Amount Paid' => $money(data_get($i, 'amount_paid')),
                'Balance' => $money($balance),
                'Status' => data_get($i, 'status'),
                'Due Date' => optional($dueAt)->format('M d, Y'),
                'Paid Date' => optional(data_get($i, 'paid_at'))->format('M d, Y') ?: '—',
                '__filter_meta' => [
                    'has_balance' => $balance > 0 ? 'Yes' : 'No',
                    'due_at' => optional($dueAt)->toDateString() ?? '',
                    'is_overdue' => $dueAt && Carbon::parse($dueAt)->startOfDay()->isPast() && $balance > 0 ? 'Yes' : 'No',
                ],
                '__actions' => $this->invoiceRowActions($i),
            ];
        });
        $attemptRows = $attempts->map(function ($a) use ($money) {
            $invoiceId = data_get($a, 'billing_invoice_id');
            $subscriptionId = data_get($a, 'billing_subscription_id');

            return [
                'Date/Time' => optional(data_get($a, 'attempted_at'))->format('M d, Y H:i'),
                'Customer' => data_get($a, 'subscription.customer_name', '—'),
                'Invoice' => data_get($a, 'invoice.invoice_number', '—'),
                'Attempt Type' => data_get($a, 'attempt_type'),
                'Attempted Amount' => $money(data_get($a, 'attempted_amount')),
                'Successful Amount' => $money(data_get($a, 'successful_amount')),
                'Gateway' => data_get($a, 'provider_name', 'Demo Gateway'),
                'Status' => data_get($a, 'status'),
                'Failure Reason' => data_get($a, 'failure_reason', '—'),
                'Provider Reference' => $this->mask((string) data_get($a, 'provider_reference', '')),
                '__actions' => array_filter([
                    $invoiceId ? $this->actionLink('View Invoice', 'admin.billing.invoices.show', ['invoice' => $invoiceId]) : null,
                    $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
                    $invoiceId && data_get($a, 'status') === 'failed'
                        ? $this->actionPost('Retry Payment', 'retry_payment', ['invoice_id' => $invoiceId])
                        : null,
                ]),
            ];
        });
        $paymentMethodRows = $subscriptions
            ->filter(fn ($s) => $this->hasCardToken($s) || data_get($s, 'card_last_four'))
            ->map(function ($s) {
                $subscriptionId = data_get($s, 'id');
                $customerKey = $this->customerKeyForSubscription($s);

                return [
                    'Customer' => data_get($s, 'customer_name'),
                    'Card Brand' => data_get($s, 'card_brand', 'Card'),
                    'Last Four' => data_get($s, 'card_last_four') ? '•••• '.data_get($s, 'card_last_four') : 'Tokenized',
                    'Expiry' => trim(data_get($s, 'card_exp_month', '--').'/'.data_get($s, 'card_exp_year', '----')),
                    'Gateway' => data_get($s, 'provider_name', 'Demo Gateway'),
                    'Verification Status' => data_get($s, 'card_verified_at') ? 'verified' : 'unverified',
                    'Default Method' => 'Yes',
                    'Status' => data_get($s, 'status') === 'cancelled' ? 'disabled' : 'active',
                    'Created Date' => optional(data_get($s, 'created_at'))->format('M d, Y'),
                    '__actions' => array_filter([
                        $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
                        $this->customerActionLink('View Customer', $customerKey),
                        $this->viewTabLink('View Mandates', 'admin.billing.payment_methods.index', 'mandates', 'cards'),
                    ]),
                ];
            });
        $partialPaymentRows = $partialInvoices->map(function ($i) use ($money) {
            return [
                'Invoice Number' => data_get($i, 'invoice_number'),
                'Customer' => data_get($i, 'subscription.customer_name', '—'),
                'Original Amount' => $money(data_get($i, 'amount_due')),
                'Amount Paid' => $money(data_get($i, 'amount_paid')),
                'Balance' => $money(data_get($i, 'balance')),
                'Recovery %' => (float) data_get($i, 'amount_due') > 0 ? round(((float) data_get($i, 'amount_paid') / (float) data_get($i, 'amount_due')) * 100, 1).'%' : '0%',
                'Last Payment Date' => optional(data_get($i, 'updated_at'))->format('M d, Y'),
                'Next Retry Date' => 'Policy based',
                'Status' => data_get($i, 'status'),
                '__actions' => $this->invoiceRowActions($i),
            ];
        })->values();

        $retryQueueRows = $overdueInvoices->map(function ($i) use ($money) {
            return [
                'Customer' => data_get($i, 'subscription.customer_name', '—'),
                'Invoice' => data_get($i, 'invoice_number'),
                'Balance' => $money(data_get($i, 'balance')),
                'Last Attempt' => optional(data_get($i, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y H:i') ?: '—',
                'Last Failure Reason' => data_get($i, 'paymentAttempts', collect())->last()?->failure_reason ?: '—',
                'Retry Count Today' => data_get($i, 'paymentAttempts', collect())->filter(fn ($a) => data_get($a, 'attempted_at') && Carbon::parse(data_get($a, 'attempted_at'))->isToday())->count(),
                'Next Retry At' => 'Policy based',
                'Retry Strategy' => 'full_balance / partial_fallback',
                'Status' => data_get($i, 'status'),
                '__actions' => $this->invoiceRowActions($i),
            ];
        })->values();

        $mandateRows = $mandates->map(function ($m) {
            $subscriptionId = data_get($m, 'billing_subscription_id');
            $subscription = data_get($m, 'subscription');
            $customerKey = $subscription ? $this->customerKeyForSubscription($subscription) : 'email:'.strtolower((string) data_get($m, 'customer_email', ''));

            return [
                'Customer' => data_get($m, 'subscription.customer_name', data_get($m, 'customer_email')),
                'Subscription' => '#'.data_get($m, 'billing_subscription_id'),
                'Mandate Type' => 'Recurring billing authorization',
                'Accepted Date' => optional(data_get($m, 'accepted_at'))->format('M d, Y H:i'),
                'IP Address' => data_get($m, 'ip_address', '—'),
                'User Agent' => str(data_get($m, 'user_agent', '—'))->limit(40),
                'Status' => 'accepted',
                '__actions' => array_filter([
                    $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
                    $customerKey !== 'email:' ? $this->customerActionLink('View Customer', $customerKey) : null,
                ]),
            ];
        })->values();

        $dueTodayRows = $dueSubscriptions->map(function ($s) use ($money) {
            $subscriptionId = data_get($s, 'id');

            return [
                'Subscription' => '#'.data_get($s, 'id'),
                'Customer' => data_get($s, 'customer_name'),
                'Plan' => data_get($s, 'plan.name', '—'),
                'Amount Due' => $money(data_get($s, 'plan.price', 0)),
                'Payment Method' => data_get($s, 'card_last_four') ? data_get($s, 'card_brand').' •••• '.data_get($s, 'card_last_four') : 'Not saved',
                'Last Payment Status' => data_get($s, 'paymentAttempts', collect())->last()?->status ?: '—',
                'Scheduled Billing Time' => optional(data_get($s, 'next_billing_at'))->format('H:i'),
                'Status' => data_get($s, 'status'),
                '__actions' => array_filter([
                    $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
                    $subscriptionId ? $this->actionPost('Bill Now', 'retry_billing', ['subscription_id' => $subscriptionId]) : null,
                ]),
            ];
        })->values();

        $overdueRows = $overdueInvoices->map(function ($i) use ($money) {
            return [
                'Invoice' => data_get($i, 'invoice_number'),
                'Customer' => data_get($i, 'subscription.customer_name', '—'),
                'Amount Due' => $money(data_get($i, 'amount_due')),
                'Amount Paid' => $money(data_get($i, 'amount_paid')),
                'Balance' => $money(data_get($i, 'balance')),
                'Days Overdue' => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()),
                'Last Attempt' => optional(data_get($i, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y') ?: '—',
                'Subscription Status' => data_get($i, 'subscription.status', '—'),
                '__actions' => $this->invoiceRowActions($i),
            ];
        })->values();

        $suspendedRows = $suspendedSubscriptions->map(function ($s) use ($money) {
            $subscriptionId = data_get($s, 'id');

            return [
                'Customer' => data_get($s, 'customer_name'),
                'Subscription' => '#'.data_get($s, 'id'),
                'Reason' => 'Past due billing balance',
                'Suspended Date' => optional(data_get($s, 'updated_at'))->format('M d, Y'),
                'Outstanding Balance' => $money(data_get($s, 'invoices', collect())->sum('balance')),
                'Last Payment Attempt' => optional(data_get($s, 'paymentAttempts', collect())->last()?->attempted_at)->format('M d, Y') ?: '—',
                'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing')),
                '__actions' => $this->subscriptionRowActions($s),
            ];
        })->values();

        $churnRows = $subscriptions->where('status', 'cancelled')->map(function ($s) use ($money) {
            $subscriptionId = data_get($s, 'id');

            return [
                'Customer' => data_get($s, 'customer_name'),
                'Subscription' => '#'.data_get($s, 'id'),
                'Plan' => data_get($s, 'plan.name', '—'),
                'Cancelled Date' => optional(data_get($s, 'cancelled_at'))->format('M d, Y') ?: '—',
                'Cancellation Reason' => 'Not captured',
                'Lost MRR' => $money(data_get($s, 'plan.price', 0)),
                'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing')),
                '__actions' => array_filter([
                    $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
                ]),
            ];
        })->values();

        $subscriptionRows = $subscriptionsForRows->map(function ($s) use ($money) {
            $outstanding = (float) data_get($s, 'invoices', collect())->sum('balance');
            $nextBilling = data_get($s, 'next_billing_at');
            $next = $nextBilling ? Carbon::parse($nextBilling) : null;

            return [
                'Subscription Number' => '#'.data_get($s, 'id'),
                'Customer' => data_get($s, 'customer_name'),
                'Plan' => data_get($s, 'plan.name', '—'),
                'Source Module' => class_basename((string) data_get($s, 'billable_type', 'Core Billing')),
                'Amount' => $money(data_get($s, 'plan.price', 0)),
                'Billing Cycle' => data_get($s, 'plan.billing_cycle', '—'),
                'Status' => data_get($s, 'status'),
                'Next Billing Date' => optional($nextBilling)->format('M d, Y') ?: '—',
                'Last Billed Date' => optional(data_get($s, 'last_billed_at'))->format('M d, Y') ?: '—',
                'Outstanding Balance' => $money($outstanding),
                '__filter_meta' => [
                    'has_partial_balance' => $outstanding > 0 ? 'Yes' : 'No',
                    'has_outstanding_balance' => $outstanding > 0 ? 'Yes' : 'No',
                    'due_today' => $next?->isToday() ? 'Yes' : 'No',
                    'past_due' => $next && $next->startOfDay()->isPast() && $outstanding > 0 ? 'Yes' : 'No',
                    'next_billing_at' => $next?->toDateString() ?? '',
                ],
                '__actions' => $this->subscriptionRowActions($s),
            ];
        });

        return [
            'dashboard' => ['title' => 'Dashboard', 'description' => 'Monitor recurring billing, collections, payment recovery, and revenue performance across every source module.', 'actions' => [
                $this->actionPost('Run Billing Now', 'run_billing'),
                $this->actionPost('Retry Failed Payments', 'run_partial_retries'),
                $this->viewTabLink('Revenue Report', 'admin.billing.reports.index', 'revenue', 'revenue'),
            ], 'summaryCards' => [['Active Subscriptions', $subscriptions->where('status', 'active')->count()], ['Monthly Recurring Revenue', $money($mrr)], ['Total Collected This Month', $money($monthCollected)], ['Due Today', $dueSubscriptions->count()], ['Failed Payments', $failed->count()], ['Partial Payments', $partialInvoices->count()], ['Overdue Invoices', $overdueInvoices->count()], ['Suspended Accounts', $suspendedSubscriptions->count()], ['Recovery Rate', $failed->count() ? round(($successful->count() / max($attempts->count(), 1)) * 100, 1).'%' : '100%'], ['Churn Rate', $subscriptions->count() ? round(($subscriptions->where('status', 'cancelled')->count() / $subscriptions->count()) * 100, 1).'%' : '0%']], 'sections' => $this->dashboardSections($successful, $failed, $dueSubscriptions, $suspendedSubscriptions)],
            'customers' => $this->tablePage('Customers', 'Manage customers linked to recurring billing across all source modules.', ['Search customers', 'Status', 'Source Module', 'Has Outstanding Balance', 'Has Saved Card', 'Created Date Range'], $customerRows, 'No billing customers found.', [
                $this->actionLink('All Subscriptions', 'admin.billing.subscriptions.index'),
                $this->actionLink('All Invoices', 'admin.billing.invoices.index'),
            ]),
            'plans' => $this->tablePage('Plans & Pricing', 'Define reusable billing products, pricing, cycles, grace periods, and partial collection rules.', ['Search plans', 'Active/Inactive', 'Billing Cycle', 'Currency', 'Source Module'], $plans->map(fn ($p) => [
                'Plan Name' => data_get($p, 'name'),
                'Code' => 'PLAN-'.str_pad((string) data_get($p, 'id'), 4, '0', STR_PAD_LEFT),
                'Price' => $money(data_get($p, 'price')),
                'Currency' => data_get($p, 'currency'),
                'Billing Cycle' => data_get($p, 'billing_cycle'),
                'Trial Days' => '0',
                'Grace Period' => config('billing.suspend_after_days_past_due', 7).' days',
                'Active Subscriptions' => data_get($p, 'subscriptions_count', data_get($p, 'subscriptions', collect())->count()),
                'Status' => data_get($p, 'is_active') ? 'active' : 'inactive',
                '__actions' => [
                    $this->actionLink('Edit Plan', 'admin.billing.plans.edit', ['plan' => data_get($p, 'id')]),
                    $this->actionLink('View Subscriptions', 'admin.billing.subscriptions.index'),
                ],
            ]), 'No billing plans found.', [
                $this->actionLink('Create Plan', 'admin.billing.plans.create'),
            ]),
            'plan_form' => ['title' => 'Plan Details', 'description' => 'Create or edit pricing terms for any recurring billing product.', 'actions' => ['Save Plan', 'Cancel'], 'formSections' => [['Plan Name', 'Plan Code', 'Description', 'Price', 'Currency', 'Billing Cycle', 'Billing Interval', 'Trial Days', 'Grace Period Days', 'Setup Fee', 'Tax Rate', 'Allow Partial Billing', 'Minimum Partial Amount', 'Status']]],
            'subscriptions' => $this->tablePage('Subscriptions', 'Track recurring agreements, billing schedules, balances, payment methods, and operational status.', ['Search subscriptions', 'Status', 'Plan', 'Source Module', 'Billing Cycle', 'Due Today', 'Past Due', 'Has Partial Balance'], $subscriptionRows, 'No recurring subscriptions found.', [
                $this->actionLink('New Subscription', 'billing.subscribe'),
                $this->actionLink('Plans', 'admin.billing.plans.index'),
                $this->viewTabLink('Due Today', 'admin.billing.collections.index', 'due', 'due'),
            ]),
            'invoices' => $this->tablePage('Invoices', 'Review generated invoices, balances, payment status, reminders, and source references.', ['Search invoices', 'Status', 'Due Date Range', 'Source Module', 'Has Balance', 'Overdue', 'Customer', 'Subscription'], $invoiceRows, 'No invoices found.', [
                $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
                $this->paymentsViewLink('Partial Payments', 'partial'),
                $this->viewTabLink('Overdue', 'admin.billing.collections.index', 'overdue', 'due'),
            ]),
            'payments' => $this->paymentsPage(
                $attempts,
                $successful,
                $failed,
                $partialInvoices,
                $overdueInvoices,
                $attemptRows,
                $partialPaymentRows,
                $retryQueueRows,
                $money,
                $monthCollected,
            ),
            'payment_methods' => $this->paymentMethodsPage($paymentMethodRows, $mandateRows),
            'collections' => $this->collectionsPage(
                $dueSubscriptions,
                $overdueInvoices,
                $suspendedSubscriptions,
                $dueTodayRows,
                $overdueRows,
                $suspendedRows,
                $money,
            ),
            'integrations' => $this->integrationsPage(),
            'reports' => $this->reportsPage(
                $attempts,
                $successful,
                $failed,
                $invoices,
                $subscriptions,
                $suspendedSubscriptions,
                $churnRows,
                $mrr,
                $money,
                $monthCollected,
            ),
            'subscription_show' => ['title' => 'Subscription Details', 'description' => 'Subscription, customer, plan, status, schedule, mandate, invoices, attempts, linked business record, and activity timeline.', 'actions' => [
                $this->actionLink('All Subscriptions', 'admin.billing.subscriptions.index'),
            ], 'sections' => $this->detailSections(['Subscription details', 'Customer details', 'Plan details', 'Current status', 'Next billing date', 'Default payment method', 'Accepted mandate', 'Invoice history', 'Payment attempts', 'Failed attempts', 'Linked business record', 'Activity timeline'])],
            'invoice_show' => ['title' => 'Invoice Details', 'description' => 'Invoice summary, customer, subscription, billing period, line items, attempts, partial payments, balance, status timeline, and source reference.', 'actions' => [
                $this->actionLink('All Invoices', 'admin.billing.invoices.index'),
            ], 'sections' => $this->detailSections(['Invoice summary', 'Customer', 'Subscription', 'Billing period', 'Line items', 'Payment attempts', 'Partial payments', 'Balance remaining', 'Status timeline', 'Linked source module reference'])],
        ];
    }

    private function tablePage(string $title, string $description, array $filters, Collection $rows, string $empty, array $actions = [], array $summaryCards = [], array $sections = []): array
    {
        return compact('title', 'description', 'filters', 'rows', 'empty', 'actions', 'summaryCards', 'sections') + ['columns' => $this->columnsFor($title)];
    }

    /**
     * @param  list<string>  $filters
     * @return list<array<string, mixed>>
     */
    private function resolveFilterDefinitions(array $filters, Collection $rows): array
    {
        if ($filters === []) {
            return [];
        }

        $definitions = [];
        $searchPlaceholder = (string) ($filters[0] ?? 'Search records');
        $definitions[] = [
            'type' => 'search',
            'name' => 'search',
            'placeholder' => str_starts_with(strtolower($searchPlaceholder), 'search')
                ? $searchPlaceholder
                : 'Search '.$searchPlaceholder,
        ];

        foreach (array_slice($filters, 1) as $label) {
            $label = (string) $label;
            $matcher = $this->filterMatcherConfig($label);
            $column = $matcher['column'] ?? $this->filterLabelToColumn($label);
            $definitions[] = [
                'type' => 'select',
                'name' => 'filter_'.Str::slug($label, '_'),
                'label' => $label,
                'column' => $column,
                'matcher' => $matcher['matcher'],
                'metaKey' => $matcher['metaKey'] ?? null,
                'options' => $this->filterOptionsFor($label, $column, $rows),
            ];
        }

        return $definitions;
    }

    private function filterLabelToColumn(string $label): ?string
    {
        return match ($label) {
            'Active/Inactive' => 'Status',
            'Gateway Name' => 'Gateway Name',
            'Client/System' => 'Client/System',
            'Verification Status' => 'Verification Status',
            'Processing Status' => 'Processing Status',
            'Event Type' => 'Event Type',
            'Attempt Type' => 'Attempt Type',
            'Failure Reason' => 'Failure Reason',
            'Failure Category' => 'Failure Category',
            'Billing Cycle' => 'Billing Cycle',
            'Source Module' => 'Source Module',
            'Retry Strategy' => 'Retry Strategy',
            'Mandate Type' => 'Mandate Type',
            'Card Brand' => 'Card Brand',
            'Subscription Status' => 'Subscription Status',
            'Status', 'Gateway', 'Plan', 'Customer', 'Currency', 'Mode', 'Invoice', 'Subscription', 'Reason',
            => $label,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    private function filterOptionsFor(string $label, ?string $column, Collection $rows): array
    {
        if ($column !== null && $rows->isNotEmpty()) {
            $fromRows = $rows
                ->pluck($column)
                ->map(fn ($value) => trim((string) $value))
                ->filter(fn (string $value) => $value !== '' && $value !== '—')
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($fromRows !== []) {
                return $fromRows;
            }
        }

        return $this->staticFilterOptions($label);
    }

    /**
     * @return list<string>
     */
    private function staticFilterOptions(string $label): array
    {
        return match ($label) {
            'Status', 'Active/Inactive' => ['active', 'inactive', 'suspended', 'cancelled', 'successful', 'failed', 'paid', 'pending', 'accepted', 'enabled', 'available'],
            'Gateway', 'Gateway Name' => ['Demo Gateway', 'Paystack', 'Stripe', 'Flutterwave', 'DPO', 'Pesapal', 'Custom Gateway'],
            'Source Module' => ['Core Billing'],
            'Currency' => ['KES', 'USD', 'NGN', 'GHS', 'ZAR'],
            'Billing Cycle' => ['monthly', 'yearly', 'weekly', 'daily'],
            'Mode' => ['test', 'live', 'demo'],
            'Attempt Type' => ['verification', 'charge', 'partial', 'retry'],
            'Failure Reason' => ['insufficient_funds', 'expired_card', 'invalid_card', 'suspected_fraud'],
            'Card Brand' => ['Visa', 'Mastercard', 'Vercel', 'Card'],
            'Verification Status' => ['verified', 'unverified'],
            'Processing Status' => ['processed', 'failed', 'pending', 'duplicate'],
            'Event Type' => ['charge.success', 'charge.failed', 'subscription.create'],
            'Date Range', 'Due Date Range', 'Created Date Range' => ['Today', 'Last 7 days', 'Last 30 days', 'All time'],
            'Has Balance', 'Has Outstanding Balance', 'Overdue', 'Due Today', 'Past Due', 'Has Partial Balance', 'Has Saved Card' => ['Yes', 'No'],
            'Capability' => ['Tokenization', 'Recurring', 'Webhooks', 'Partial collection'],
            'Expiry Window' => ['Expired', 'Expiring this month', 'Expiring next month'],
            'Amount Range' => ['Under 1,000', '1,000 – 10,000', 'Over 10,000'],
            default => [],
        };
    }

    /**
     * @param  list<array<string, mixed>>  $filterDefinitions
     * @return array<string, mixed>
     */
    private function filterPayloadForView(array $filterDefinitions): array
    {
        $initialSelects = collect(request()->query())
            ->filter(fn ($value, $key) => str_starts_with((string) $key, 'filter_'))
            ->map(fn ($value) => (string) $value)
            ->all();

        return [
            'filterDefs' => $filterDefinitions,
            'initialSearch' => trim((string) request()->query('search', '')),
            'initialSelects' => $initialSelects,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $definitions
     */
    private function applyRowFilters(Collection $rows, array $definitions): Collection
    {
        $search = trim((string) request()->query('search', ''));

        if ($search !== '') {
            $needle = strtolower($search);
            $rows = $rows->filter(function (array $row) use ($needle) {
                foreach ($row as $column => $value) {
                    if (str_starts_with((string) $column, '__')) {
                        continue;
                    }
                    if (str_contains(strtolower((string) $value), $needle)) {
                        return true;
                    }
                }

                return false;
            });
        }

        foreach ($definitions as $definition) {
            if (($definition['type'] ?? '') !== 'select') {
                continue;
            }

            $selected = request()->query((string) ($definition['name'] ?? ''));
            if ($selected === null || $selected === '') {
                continue;
            }

            $rows = $rows->filter(fn (array $row) => $this->rowPassesFilter($row, $definition, (string) $selected));
        }

        return $rows->values();
    }

    /**
     * @return array{matcher: string, metaKey?: string, column?: string|null}
     */
    private function filterMatcherConfig(string $label): array
    {
        return match ($label) {
            'Has Outstanding Balance' => ['matcher' => 'yes_no', 'metaKey' => 'has_outstanding_balance'],
            'Has Saved Card' => ['matcher' => 'yes_no', 'metaKey' => 'has_saved_card'],
            'Has Balance' => ['matcher' => 'yes_no', 'metaKey' => 'has_balance'],
            'Has Partial Balance' => ['matcher' => 'yes_no', 'metaKey' => 'has_partial_balance'],
            'Overdue' => ['matcher' => 'yes_no', 'metaKey' => 'is_overdue'],
            'Due Today' => ['matcher' => 'yes_no', 'metaKey' => 'due_today'],
            'Past Due' => ['matcher' => 'yes_no', 'metaKey' => 'past_due'],
            'Created Date Range' => ['matcher' => 'date_range', 'metaKey' => 'created_at'],
            'Due Date Range' => ['matcher' => 'date_range', 'metaKey' => 'due_at'],
            'Date Range' => ['matcher' => 'date_range', 'metaKey' => 'record_at'],
            default => [
                'matcher' => 'column',
                'column' => $this->filterLabelToColumn($label),
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $definition
     */
    private function rowPassesFilter(array $row, array $definition, string $selected): bool
    {
        $row = $this->attachFilterMetaToRow($row);
        $meta = (array) ($row['__filter_meta'] ?? []);
        $matcher = (string) ($definition['matcher'] ?? 'column');

        return match ($matcher) {
            'yes_no' => ($meta[(string) ($definition['metaKey'] ?? '')] ?? '') === $selected,
            'date_range' => $this->dateValueInRange((string) ($meta[(string) ($definition['metaKey'] ?? '')] ?? ''), $selected),
            'column' => $this->filterValuesMatch((string) data_get($row, (string) ($definition['column'] ?? '')), $selected),
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attachFilterMetaToRow(array $row): array
    {
        $meta = (array) ($row['__filter_meta'] ?? []);

        foreach (['Outstanding Balance', 'Balance'] as $column) {
            if (! isset($row[$column])) {
                continue;
            }

            $hasAmount = $this->moneyDisplayHasPositiveAmount((string) $row[$column]);
            $meta['has_outstanding_balance'] ??= $hasAmount ? 'Yes' : 'No';
            $meta['has_balance'] ??= $hasAmount ? 'Yes' : 'No';
        }

        if (isset($row['Default Payment Method'])) {
            $meta['has_saved_card'] ??= str_contains(strtolower((string) $row['Default Payment Method']), 'not saved') ? 'No' : 'Yes';
        }

        foreach ([
            'Created Date' => 'created_at',
            'Due Date' => 'due_at',
            'Date/Time' => 'record_at',
            'Date' => 'record_at',
            'Cancelled Date' => 'cancelled_at',
            'Next Billing Date' => 'next_billing_at',
        ] as $column => $key) {
            if (! isset($row[$column]) || ($row[$column] ?? '') === '—' || ! empty($meta[$key])) {
                continue;
            }

            $parsed = $this->parseFilterDate((string) $row[$column]);
            if ($parsed !== null) {
                $meta[$key] = $parsed;
            }
        }

        if (! empty($meta['next_billing_at'])) {
            $next = Carbon::parse((string) $meta['next_billing_at']);
            $meta['due_today'] ??= $next->isToday() ? 'Yes' : 'No';
            $outstanding = ($meta['has_outstanding_balance'] ?? 'No') === 'Yes';
            $meta['past_due'] ??= $next->startOfDay()->isPast() && $outstanding ? 'Yes' : 'No';
        }

        if (isset($meta['has_outstanding_balance'])) {
            $meta['has_partial_balance'] ??= $meta['has_outstanding_balance'];
        }

        if (! empty($meta['due_at'])) {
            $pastDue = Carbon::parse((string) $meta['due_at'])->startOfDay()->isPast();
            $hasBalance = ($meta['has_balance'] ?? 'No') === 'Yes';
            $meta['is_overdue'] ??= $pastDue && $hasBalance ? 'Yes' : 'No';
        }

        $row['__filter_meta'] = $meta;

        return $row;
    }

    private function filterValuesMatch(string $cell, string $selected): bool
    {
        $cell = trim($cell);
        $selected = trim($selected);

        if ($cell === '' || $selected === '') {
            return $cell === $selected;
        }

        return strcasecmp($cell, $selected) === 0;
    }

    private function moneyDisplayHasPositiveAmount(string $display): bool
    {
        $numeric = (float) preg_replace('/[^\d.]/', '', $display);

        return $numeric > 0;
    }

    private function parseFilterDate(string $display): ?string
    {
        $display = trim($display);
        if ($display === '' || $display === '—') {
            return null;
        }

        try {
            return Carbon::parse($display)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function dateValueInRange(string $isoDate, string $range): bool
    {
        if ($range === '' || $range === 'All time') {
            return true;
        }

        if ($isoDate === '') {
            return false;
        }

        try {
            $date = Carbon::parse($isoDate)->startOfDay();
        } catch (\Throwable) {
            return false;
        }

        $today = now()->startOfDay();

        return match ($range) {
            'Today' => $date->equalTo($today),
            'Last 7 days' => $date->betweenIncluded($today->copy()->subDays(6), $today),
            'Last 30 days' => $date->betweenIncluded($today->copy()->subDays(29), $today),
            default => true,
        };
    }

    private function queryView(string $default, array $allowed): string
    {
        $view = (string) request()->query('view', $default);

        return in_array($view, $allowed, true) ? $view : $default;
    }

    /**
     * @param  list<array{label: string, view: string, count: int}>  $tabs
     * @param  array<string, array<string, mixed>>  $variants
     * @return array<string, mixed>
     */
    private function tabbedPage(string $routeName, string $pageTitle, string $defaultView, array $tabs, array $variants): array
    {
        $view = $this->queryView($defaultView, array_keys($variants));
        $page = $variants[$view] ?? $variants[$defaultView];
        $page['title'] = $pageTitle;

        return array_merge($page, [
            'pageTabs' => $tabs,
            'activeView' => $view,
            'tabRoute' => $routeName,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentsPage(
        Collection $attempts,
        Collection $successful,
        Collection $failed,
        Collection $partialInvoices,
        Collection $overdueInvoices,
        Collection $attemptRows,
        Collection $partialPaymentRows,
        Collection $retryQueueRows,
        callable $money,
        float $monthCollected,
    ): array {
        return $this->tabbedPage('admin.billing.payments.index', 'Payments', 'all', [
            ['label' => 'All Attempts', 'view' => 'all', 'count' => $attempts->count()],
            ['label' => 'Successful', 'view' => 'successful', 'count' => $successful->count()],
            ['label' => 'Failed', 'view' => 'failed', 'count' => $failed->count()],
            ['label' => 'Partial', 'view' => 'partial', 'count' => $partialInvoices->count()],
            ['label' => 'Retry Queue', 'view' => 'retry', 'count' => $overdueInvoices->count()],
        ], [
            'all' => $this->tablePage(
                'Payments',
                'Inspect verification attempts, full charges, partial charges, retries, and gateway responses.',
                ['Search attempts', 'Status', 'Attempt Type', 'Gateway', 'Date Range', 'Failure Reason', 'Amount Range'],
                $attemptRows,
                'No payment attempts found.',
                [
                    $this->actionLink('Invoices', 'admin.billing.invoices.index'),
                    $this->actionPost('Retry All Balances', 'run_partial_retries'),
                ],
            ),
            'successful' => $this->tablePage(
                'Payments',
                'Confirmed collections and receipts across all gateways and source modules.',
                ['Search payments', 'Gateway', 'Date Range', 'Source Module'],
                $attemptRows->where('Status', 'successful')->values(),
                'No successful payments found.',
                [
                    $this->actionLink('Invoices', 'admin.billing.invoices.index'),
                ],
                [
                    ['Total Successful Today', $money($successful->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->sum('successful_amount'))],
                    ['Total Successful This Month', $money($monthCollected)],
                    ['Number of Successful Payments', $successful->count()],
                    ['Average Payment Amount', $money($successful->avg('successful_amount'))],
                ],
            ),
            'failed' => $this->tablePage(
                'Payments',
                'Failures requiring recovery action. Only insufficient funds failures are eligible for partial fallback billing.',
                ['Search failures', 'Gateway', 'Failure Reason', 'Failure Category', 'Date Range'],
                $attemptRows->where('Status', 'failed')->values(),
                'No failed payments found.',
                [
                    $this->actionPost('Retry All Balances', 'run_partial_retries'),
                ],
                [
                    ['Failed Today', $failed->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->count()],
                    ['Failed This Month', $failed->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isCurrentMonth())->count()],
                    ['Recoverable Failures', $failed->where('failure_reason', 'insufficient_funds')->count()],
                    ['Non-Recoverable Failures', $failed->whereIn('failure_reason', ['expired_card', 'invalid_card', 'suspected_fraud'])->count()],
                ],
            ),
            'partial' => $this->tablePage(
                'Payments',
                'Invoices with partial recovery and remaining balances scheduled for follow-up collection.',
                ['Search invoices', 'Customer', 'Status', 'Next Retry Date'],
                $partialPaymentRows,
                'No partially paid invoices found.',
                [
                    $this->actionPost('Retry All Balances', 'run_partial_retries'),
                    $this->actionLink('All Invoices', 'admin.billing.invoices.index'),
                ],
                [
                    ['Total Partial Collected', $money($partialInvoices->sum('amount_paid'))],
                    ['Remaining Balance', $money($partialInvoices->sum('balance'))],
                    ['Partially Paid Invoices', $partialInvoices->count()],
                    ['Average Recovery %', $partialInvoices->count() ? round($partialInvoices->avg(fn ($i) => (float) data_get($i, 'amount_due') > 0 ? ((float) data_get($i, 'amount_paid') / (float) data_get($i, 'amount_due')) * 100 : 0), 1).'%' : '0%'],
                ],
            ),
            'retry' => $this->tablePage(
                'Payments',
                'Scheduled recovery work for failed or partially collected balances.',
                ['Search queue', 'Retry Strategy', 'Status', 'Due Date'],
                $retryQueueRows,
                'No invoices are scheduled for retry.',
                [
                    $this->actionPost('Run Retries Now', 'run_partial_retries'),
                ],
                [
                    ['Due for Retry Today', $overdueInvoices->count()],
                    ['Scheduled Retries', $overdueInvoices->count()],
                    ['Blocked Retries', $failed->whereIn('failure_reason', ['expired_card', 'invalid_card'])->count()],
                    ['Max Attempts Reached', 0],
                ],
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentMethodsPage(Collection $paymentMethodRows, Collection $mandateRows): array
    {
        return $this->tabbedPage('admin.billing.payment_methods.index', 'Payment Methods', 'cards', [
            ['label' => 'Saved Cards', 'view' => 'cards', 'count' => $paymentMethodRows->count()],
            ['label' => 'Mandates', 'view' => 'mandates', 'count' => $mandateRows->count()],
            ['label' => 'Expired', 'view' => 'expired', 'count' => 0],
        ], [
            'cards' => $this->tablePage(
                'Saved Cards / Tokens',
                'Tokenized payment methods only. Full card numbers and CVV are never displayed.',
                ['Search cards', 'Gateway', 'Card Brand', 'Expired', 'Expiring Soon', 'Verified/Unverified', 'Active/Disabled'],
                $paymentMethodRows->values(),
                'No payment methods have been saved yet.',
                [$this->actionLink('Subscriptions', 'admin.billing.subscriptions.index')],
            ),
            'mandates' => $this->tablePage(
                'Mandates / Authorizations',
                'Customer consent records for recurring billing, retry policy, cancellation policy, and partial collections where enabled.',
                ['Search mandates', 'Status', 'Mandate Type', 'Accepted Date'],
                $mandateRows,
                'No mandates have been accepted yet.',
                [
                    $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
                    $this->actionLink('Customers', 'admin.billing.customers.index'),
                ],
                [],
                ['Customer authorized recurring billing', 'Customer authorized partial collections if enabled', 'Customer accepted retry policy', 'Customer accepted cancellation policy'],
            ),
            'expired' => $this->tablePage(
                'Expired Cards',
                'Cards that are expired or approaching expiry and may block future collections.',
                ['Search cards', 'Gateway', 'Expiry Window', 'Customer'],
                collect(),
                'No expired or soon-to-expire cards found.',
                [$this->actionLink('Subscriptions', 'admin.billing.subscriptions.index')],
                [['Already Expired', 0], ['Expiring This Month', 0], ['Expiring Next Month', 0], ['Active Subscriptions Affected', 0]],
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectionsPage(
        Collection $dueSubscriptions,
        Collection $overdueInvoices,
        Collection $suspendedSubscriptions,
        Collection $dueTodayRows,
        Collection $overdueRows,
        Collection $suspendedRows,
        callable $money,
    ): array {
        return $this->tabbedPage('admin.billing.collections.index', 'Collections', 'due', [
            ['label' => 'Due Today', 'view' => 'due', 'count' => $dueSubscriptions->count()],
            ['label' => 'Overdue', 'view' => 'overdue', 'count' => $overdueInvoices->count()],
            ['label' => 'Suspended', 'view' => 'suspended', 'count' => $suspendedSubscriptions->count()],
            ['label' => 'Recovered', 'view' => 'recovered', 'count' => 0],
        ], [
            'due' => $this->tablePage(
                'Due Today',
                'Subscriptions scheduled for collection today.',
                ['Search subscriptions', 'Plan', 'Gateway', 'Status'],
                $dueTodayRows,
                'No subscriptions are due for billing today.',
                [
                    $this->actionPost('Bill All Due Now', 'run_billing'),
                    $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
                ],
                [
                    ['Due Today Count', $dueSubscriptions->count()],
                    ['Amount Due Today', $money($dueSubscriptions->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))],
                    ['Already Collected', $money(0)],
                    ['Pending Collection', $money($dueSubscriptions->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))],
                ],
            ),
            'overdue' => $this->tablePage(
                'Overdue Invoices',
                'Balances past due date requiring reminders, retries, or suspension workflows.',
                ['Search invoices', 'Days Overdue', 'Customer', 'Subscription Status'],
                $overdueRows,
                'No overdue invoices found.',
                [
                    $this->actionPost('Retry All Balances', 'run_partial_retries'),
                    $this->paymentsViewLink('Retry Queue', 'retry'),
                    $this->viewTabLink('Suspended', 'admin.billing.collections.index', 'suspended', 'due'),
                ],
                [
                    ['Total Overdue Amount', $money($overdueInvoices->sum('balance'))],
                    ['Overdue Customers', $overdueInvoices->pluck('subscription.customer_email')->unique()->count()],
                    ['1-7 Days Overdue', $overdueInvoices->filter(fn ($i) => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()) <= 7)->count()],
                    ['8+ Days Overdue', $overdueInvoices->filter(fn ($i) => Carbon::parse(data_get($i, 'due_at'))->diffInDays(now()) >= 8)->count()],
                ],
            ),
            'suspended' => $this->tablePage(
                'Suspended Accounts',
                'Subscriptions suspended after unresolved balances or billing policy violations.',
                ['Search accounts', 'Source Module', 'Reason', 'Date Range'],
                $suspendedRows,
                'No suspended accounts found.',
                [
                    $this->viewTabLink('Overdue', 'admin.billing.collections.index', 'overdue', 'due'),
                    $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
                ],
                [
                    ['Suspended Accounts', $suspendedSubscriptions->count()],
                    ['Suspended Balance', $money($suspendedSubscriptions->sum(fn ($s) => data_get($s, 'invoices', collect())->sum('balance')))],
                    ['Recoverable Suspensions', $suspendedSubscriptions->count()],
                    ['Recovered This Month', 0],
                ],
            ),
            'recovered' => $this->tablePage(
                'Recovered Payments',
                'Payments recovered after earlier failures through retries, partial collections, manual payments, or card updates.',
                ['Search recoveries', 'Recovery Method', 'Gateway', 'Date Range'],
                collect(),
                'No recovered payments found.',
                [
                    $this->paymentsViewLink('Successful Payments', 'successful'),
                    $this->paymentsViewLink('Partial Payments', 'partial'),
                ],
                [
                    ['Recovered Today', $money(0)],
                    ['Recovered This Month', $money(0)],
                    ['Recovery Rate', '0%'],
                    ['Average Days to Recover', '0'],
                ],
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function integrationsPage(): array
    {
        $gatewayRows = collect(['Demo Gateway', 'DPO', 'Flutterwave', 'Pesapal', 'Paystack', 'Stripe', 'Custom Gateway'])->map(fn ($g) => [
            'Gateway Name' => $g,
            'Status' => $g === 'Demo Gateway' ? 'enabled' : 'available',
            'Mode' => config('app.env') === 'production' ? 'live' : 'test',
            'Supports Tokenization' => 'Yes',
            'Supports Recurring Billing' => 'Yes',
            'Supports Webhooks' => 'Yes',
            'Supports Partial Collection' => 'Yes',
            'Last Health Check' => 'Not checked',
            '__actions' => [
                $this->actionLink('Billing Settings', 'admin.billing.settings'),
                $this->viewTabLink('Webhooks', 'admin.billing.integrations.index', 'webhooks', 'gateways'),
            ],
        ])->values();

        return $this->tabbedPage('admin.billing.integrations.index', 'Integrations', 'gateways', [
            ['label' => 'Gateways', 'view' => 'gateways', 'count' => $gatewayRows->count()],
            ['label' => 'Webhooks', 'view' => 'webhooks', 'count' => 0],
            ['label' => 'API Keys', 'view' => 'api_keys', 'count' => 0],
        ], [
            'gateways' => $this->tablePage(
                'Payment Gateways',
                'Configure gateway capabilities, modes, webhook support, and recurring collection settings.',
                ['Search gateways', 'Status', 'Mode', 'Capability'],
                $gatewayRows,
                'No gateways configured.',
                [
                    $this->actionLink('Billing Settings', 'admin.billing.settings'),
                    $this->viewTabLink('Webhooks', 'admin.billing.integrations.index', 'webhooks', 'gateways'),
                ],
            ),
            'webhooks' => $this->tablePage(
                'Webhooks',
                'Masked gateway webhook processing logs and replay controls.',
                ['Search webhooks', 'Gateway', 'Event Type', 'Processing Status', 'Date Range'],
                collect(),
                'No webhook logs found.',
                [
                    $this->viewTabLink('Gateways', 'admin.billing.integrations.index', 'gateways', 'gateways'),
                    $this->actionLink('Billing Settings', 'admin.billing.settings'),
                ],
                [['Webhooks Today', 0], ['Successful Processing', 0], ['Failed Processing', 0], ['Duplicate Ignored', 0]],
            ),
            'api_keys' => $this->tablePage(
                'API Keys',
                'Manage masked API keys for external systems integrating with the billing engine.',
                ['Search API keys', 'Client/System', 'Permissions', 'Status'],
                collect(),
                'No API keys have been created yet.',
                [$this->viewTabLink('Gateways', 'admin.billing.integrations.index', 'gateways', 'gateways')],
                [],
                ['create_customer', 'create_subscription', 'create_invoice', 'read_invoice', 'charge_payment_method', 'cancel_subscription', 'webhook_receive'],
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function reportsPage(
        Collection $attempts,
        Collection $successful,
        Collection $failed,
        Collection $invoices,
        Collection $subscriptions,
        Collection $suspendedSubscriptions,
        Collection $churnRows,
        float $mrr,
        callable $money,
        float $monthCollected,
    ): array {
        return $this->tabbedPage('admin.billing.reports.index', 'Reports', 'revenue', [
            ['label' => 'Revenue', 'view' => 'revenue', 'count' => $successful->count()],
            ['label' => 'MRR / ARR', 'view' => 'recurring', 'count' => $subscriptions->where('status', 'active')->count()],
            ['label' => 'Failed Payments', 'view' => 'failed', 'count' => $failed->count()],
            ['label' => 'Churn', 'view' => 'churn', 'count' => $subscriptions->where('status', 'cancelled')->count()],
        ], [
            'revenue' => array_merge($this->reportPage('Revenue Report', 'Analyze collected, outstanding, failed, and recovered revenue.', $money($successful->sum('successful_amount')), [['Total Revenue', $money($successful->sum('successful_amount'))], ['Revenue This Month', $money($monthCollected)], ['Revenue Today', $money($successful->filter(fn ($a) => Carbon::parse(data_get($a, 'attempted_at'))->isToday())->sum('successful_amount'))], ['Outstanding Balance', $money($invoices->sum('balance'))], ['Failed Revenue', $money($failed->sum('attempted_amount'))], ['Recovered Revenue', $money(0)]], ['Revenue by month', 'Revenue by source module', 'Revenue by gateway', 'Paid vs unpaid invoices']), ['actions' => [
                $this->actionLink('Invoices', 'admin.billing.invoices.index'),
            ]]),
            'recurring' => array_merge($this->reportPage('MRR / ARR', 'Recurring revenue metrics, movement, retention, and subscription growth.', $money($mrr), [['MRR', $money($mrr)], ['ARR', $money($mrr * 12)], ['New MRR', $money($mrr)], ['Expansion MRR', $money(0)], ['Contraction MRR', $money(0)], ['Churned MRR', $money(0)], ['Net Revenue Retention', '100%']], ['MRR trend', 'ARR trend', 'Subscription growth']), ['actions' => [
                $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
            ]]),
            'failed' => array_merge($this->reportPage('Failed Payment Report', 'Failure analytics by reason, gateway, customer, and recoverability.', $money($failed->sum('attempted_amount')), [['Failure Rate', $attempts->count() ? round(($failed->count() / $attempts->count()) * 100, 1).'%' : '0%'], ['Failed Amount', $money($failed->sum('attempted_amount'))], ['Recoverable Amount', $money($failed->where('failure_reason', 'insufficient_funds')->sum('attempted_amount'))], ['Non-Recoverable Amount', $money($failed->whereIn('failure_reason', ['expired_card', 'invalid_card'])->sum('attempted_amount'))], ['Recovery Rate', '0%']], ['Failed payments by reason', 'Failed payments by gateway', 'Failed payments over time']), ['actions' => [
                $this->paymentsViewLink('Failed Payments', 'failed'),
                $this->paymentsViewLink('Retry Queue', 'retry'),
            ]]),
            'churn' => $this->tablePage('Churn Report', 'Subscription cancellations, lost recurring revenue, voluntary churn, and involuntary suspensions.', ['Search churn', 'Plan', 'Source Module', 'Date Range'], $churnRows, 'No churned subscriptions found.', [
                $this->actionLink('Subscriptions', 'admin.billing.subscriptions.index'),
                $this->viewTabLink('Suspended', 'admin.billing.collections.index', 'suspended', 'due'),
            ], [['Cancelled Subscriptions', $subscriptions->where('status', 'cancelled')->count()], ['Churn Rate', $subscriptions->count() ? round(($subscriptions->where('status', 'cancelled')->count() / $subscriptions->count()) * 100, 1).'%' : '0%'], ['Revenue Lost', $money($subscriptions->where('status', 'cancelled')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0)))], ['Voluntary Cancellations', $subscriptions->where('status', 'cancelled')->count()], ['Involuntary Suspensions', $suspendedSubscriptions->count()]], ['Churn trend', 'Churn by plan', 'Churn by source module', 'Voluntary vs involuntary churn']),
        ]);
    }

    /**
     * @return array{label: string, url: string, method: string}
     */
    private function paymentsViewLink(string $label, string $view): array
    {
        return $this->viewTabLink($label, 'admin.billing.payments.index', $view, 'all');
    }

    /**
     * @return array{label: string, url: string, method: string}
     */
    private function viewTabLink(string $label, string $routeName, string $view, string $defaultView): array
    {
        return $this->actionLink($label, $routeName, $view === $defaultView ? [] : ['view' => $view]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{label: string, url: string, method: string}
     */
    private function actionLink(string $label, string $routeName, array $params = []): array
    {
        return [
            'label' => $label,
            'url' => route($routeName, $params),
            'method' => 'get',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function withViewUrl(array $row, ?string $url): array
    {
        if ($url) {
            $row['__view_url'] = $url;
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{label: string, url: string, method: string, payload: array<string, mixed>}
     */
    private function actionPost(string $label, string $actionKey, array $payload = []): array
    {
        return [
            'label' => $label,
            'url' => route('admin.billing.actions.run'),
            'method' => 'post',
            'payload' => array_merge(['action' => $actionKey], $payload),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function invoiceRowActions(mixed $invoice): array
    {
        $invoiceId = data_get($invoice, 'id');
        $subscriptionId = data_get($invoice, 'billing_subscription_id');

        return array_values(array_filter([
            $invoiceId ? $this->actionLink('View Invoice', 'admin.billing.invoices.show', ['invoice' => $invoiceId]) : null,
            $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
            $invoiceId ? $this->actionPost('Retry Payment', 'retry_payment', ['invoice_id' => $invoiceId]) : null,
        ]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function subscriptionRowActions(mixed $subscription): array
    {
        $subscriptionId = data_get($subscription, 'id');
        $isSuspended = data_get($subscription, 'status') === 'suspended';

        return array_values(array_filter([
            $subscriptionId ? $this->actionLink('View Subscription', 'admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null,
            $subscriptionId ? $this->actionPost('Retry Billing', 'retry_billing', ['subscription_id' => $subscriptionId]) : null,
            $subscriptionId ? [
                'label' => $isSuspended ? 'Reactivate' : 'Suspend',
                'url' => route($isSuspended ? 'admin.billing.subscriptions.reactivate' : 'admin.billing.subscriptions.suspend', ['billingSubscription' => $subscriptionId]),
                'method' => 'post',
            ] : null,
            $subscriptionId ? [
                'label' => 'Cancel',
                'url' => route('admin.billing.subscriptions.cancel', ['billingSubscription' => $subscriptionId]),
                'method' => 'post',
            ] : null,
        ]));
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

    private function buildDashboardPayload(): array
    {
        $base = $this->buildPage('dashboard');
        $plans = $this->plansData();
        $subscriptions = $this->subscriptionsData();
        $invoices = $this->invoicesData();
        $attempts = $this->attemptsData();
        $currency = $invoices->first()->currency ?? $plans->first()->currency ?? config('billing.currency', 'KES');
        $successful = $attempts->where('status', 'successful');
        $failed = $attempts->where('status', 'failed');
        $partialInvoices = $invoices->filter(fn ($invoice) => (float) data_get($invoice, 'amount_paid', 0) > 0 && (float) data_get($invoice, 'balance', 0) > 0);
        $overdueInvoices = $invoices->filter(fn ($invoice) => data_get($invoice, 'due_at') && Carbon::parse(data_get($invoice, 'due_at'))->isPast() && (float) data_get($invoice, 'balance', 0) > 0);
        $dueSubscriptions = $subscriptions->filter(fn ($subscription) => data_get($subscription, 'next_billing_at') && Carbon::parse(data_get($subscription, 'next_billing_at'))->isToday());
        $suspendedSubscriptions = $subscriptions->where('status', 'suspended');
        $money = fn ($amount) => $currency.' '.number_format((float) $amount, 2);
        $monthCollected = $successful->filter(fn ($a) => data_get($a, 'attempted_at') && Carbon::parse(data_get($a, 'attempted_at'))->isCurrentMonth())->sum('successful_amount');
        $mrr = $subscriptions->where('status', 'active')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0));
        $recoveryRate = $attempts->count() ? round(($successful->count() / $attempts->count()) * 100, 1) : 100;
        $churnRate = $subscriptions->count() ? round(($subscriptions->where('status', 'cancelled')->count() / $subscriptions->count()) * 100, 1) : 0;
        $collectionsTrend = $this->monthlyAmountSeries($successful, 'successful_amount');
        $failedTrend = $this->monthlyCountSeries($failed);
        $subscriptionGrowth = $this->monthlySubscriptionSeries($subscriptions);
        $mrrTrend = $this->monthlyMrrSeries($subscriptions);

        return array_merge($base, [
            'currency' => $currency,
            'metrics' => [
                ['key' => 'active_subscriptions', 'label' => 'Active Subscriptions', 'value' => (string) $subscriptions->where('status', 'active')->count(), 'trend' => $this->percentChange(end($subscriptionGrowth) ?: 0, $subscriptionGrowth[count($subscriptionGrowth) - 2] ?? 0), 'tone' => 'cyan', 'series' => $subscriptionGrowth],
                ['key' => 'mrr', 'label' => 'MRR', 'value' => $money($mrr), 'trend' => $this->percentChange(end($mrrTrend) ?: 0, $mrrTrend[count($mrrTrend) - 2] ?? 0), 'tone' => 'emerald', 'series' => $mrrTrend],
                ['key' => 'collections', 'label' => 'Collections This Month', 'value' => $money($monthCollected), 'trend' => $this->percentChange(end($collectionsTrend) ?: 0, $collectionsTrend[count($collectionsTrend) - 2] ?? 0), 'tone' => 'emerald', 'series' => $collectionsTrend],
                ['key' => 'due_today', 'label' => 'Due Today', 'value' => (string) $dueSubscriptions->count(), 'trend' => null, 'tone' => 'amber', 'series' => []],
                ['key' => 'failed', 'label' => 'Failed Payments', 'value' => (string) $failed->count(), 'trend' => $this->percentChange(end($failedTrend) ?: 0, $failedTrend[count($failedTrend) - 2] ?? 0), 'tone' => 'red', 'series' => $failedTrend],
                ['key' => 'recovery', 'label' => 'Recovery Rate', 'value' => $recoveryRate.'%', 'trend' => null, 'tone' => 'cyan', 'series' => []],
                ['key' => 'churn', 'label' => 'Churn', 'value' => $churnRate.'%', 'trend' => null, 'tone' => 'slate', 'series' => []],
                ['key' => 'overdue', 'label' => 'Overdue Invoices', 'value' => (string) $overdueInvoices->count(), 'trend' => null, 'tone' => 'amber', 'series' => []],
            ],
            'chartLabels' => $this->lastSixMonthLabels(),
            'collectionsTrend' => $collectionsTrend,
            'mrrTrend' => $mrrTrend,
            'failedTrend' => $failedTrend,
            'subscriptionGrowth' => $subscriptionGrowth,
            'failedQueue' => $failed->sortByDesc('attempted_at')->take(6)->map(fn ($a) => [
                'customer' => data_get($a, 'subscription.customer_name', '—'),
                'invoice' => data_get($a, 'invoice.invoice_number', '—'),
                'amount' => $money(data_get($a, 'attempted_amount', 0)),
                'reason' => str(data_get($a, 'failure_reason', '—'))->limit(48),
                'when' => optional(data_get($a, 'attempted_at'))->diffForHumans() ?: '—',
                'status' => data_get($a, 'status', 'failed'),
                'invoice_id' => data_get($a, 'billing_invoice_id'),
            ])->values(),
            'billingAlerts' => collect([
                $failed->count() ? ['tone' => 'red', 'title' => 'Failed payments need attention', 'body' => $failed->count().' failed attempts in the ledger.', 'url' => route('admin.billing.payments.index', ['view' => 'failed'])] : null,
                $overdueInvoices->count() ? ['tone' => 'amber', 'title' => 'Overdue invoices in collections', 'body' => $overdueInvoices->count().' invoices past due with balance outstanding.', 'url' => route('admin.billing.collections.index', ['view' => 'overdue'])] : null,
                $dueSubscriptions->count() ? ['tone' => 'cyan', 'title' => 'Billing cycle due today', 'body' => $dueSubscriptions->count().' subscriptions scheduled for collection.', 'url' => route('admin.billing.collections.index', ['view' => 'due'])] : null,
                $suspendedSubscriptions->count() ? ['tone' => 'slate', 'title' => 'Suspended accounts', 'body' => $suspendedSubscriptions->count().' subscriptions currently suspended.', 'url' => route('admin.billing.collections.index', ['view' => 'suspended'])] : null,
            ])->filter()->values(),
            'recentInvoices' => $invoices->take(8)->map(fn ($i) => [
                'number' => data_get($i, 'invoice_number'),
                'customer' => data_get($i, 'subscription.customer_name', '—'),
                'amount' => $money(data_get($i, 'amount_due', 0)),
                'balance' => $money(data_get($i, 'balance', 0)),
                'status' => data_get($i, 'status'),
                'due' => optional(data_get($i, 'due_at'))->format('M d') ?: '—',
                'url' => route('admin.billing.invoices.show', ['invoice' => data_get($i, 'id')]),
            ]),
            'activityFeed' => $attempts->take(10)->map(fn ($a) => [
                'title' => ucfirst((string) data_get($a, 'status', 'attempt')).' payment · '.data_get($a, 'subscription.customer_name', 'Customer'),
                'meta' => $money(data_get($a, 'successful_amount', 0) ?: data_get($a, 'attempted_amount', 0)).' · '.optional(data_get($a, 'attempted_at'))->diffForHumans(),
                'tone' => data_get($a, 'status') === 'successful' ? 'emerald' : (data_get($a, 'status') === 'failed' ? 'red' : 'slate'),
            ]),
            'operationalStatus' => [
                'gateway' => ucfirst((string) config('billing.active_gateway', 'demo')),
                'mode' => ucfirst((string) config('billing.gateway_mode', 'demo')),
                'next_run' => 'Daily · '.now()->addDay()->startOfDay()->format('M d, H:i'),
                'processing' => 'Ready',
            ],
            'retryPipeline' => [
                ['label' => 'Retry queue', 'count' => $overdueInvoices->count(), 'url' => route('admin.billing.payments.index', ['view' => 'retry'])],
                ['label' => 'Partial balances', 'count' => $partialInvoices->count(), 'url' => route('admin.billing.payments.index', ['view' => 'partial'])],
                ['label' => 'Due today', 'count' => $dueSubscriptions->count(), 'url' => route('admin.billing.collections.index', ['view' => 'due'])],
            ],
        ]);
    }

    private function lastSixMonthLabels(): array
    {
        return collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('M'))->all();
    }

    private function monthlyAmountSeries(Collection $attempts, string $amountKey): array
    {
        return collect(range(5, 0))->map(function ($i) use ($attempts, $amountKey) {
            $month = now()->subMonths($i);

            return (float) $attempts->filter(function ($attempt) use ($month) {
                $at = data_get($attempt, 'attempted_at');

                return $at && Carbon::parse($at)->isSameMonth($month);
            })->sum($amountKey);
        })->reverse()->values()->all();
    }

    private function monthlyCountSeries(Collection $attempts): array
    {
        return collect(range(5, 0))->map(function ($i) use ($attempts) {
            $month = now()->subMonths($i);

            return $attempts->filter(function ($attempt) use ($month) {
                $at = data_get($attempt, 'attempted_at');

                return $at && Carbon::parse($at)->isSameMonth($month);
            })->count();
        })->reverse()->values()->all();
    }

    private function monthlySubscriptionSeries(Collection $subscriptions): array
    {
        return collect(range(5, 0))->map(function ($i) use ($subscriptions) {
            $month = now()->subMonths($i);

            return $subscriptions->filter(function ($subscription) use ($month) {
                $created = data_get($subscription, 'created_at');

                return $created && Carbon::parse($created)->lte($month->copy()->endOfMonth());
            })->where('status', 'active')->count();
        })->reverse()->values()->all();
    }

    private function monthlyMrrSeries(Collection $subscriptions): array
    {
        return collect(range(5, 0))->map(function ($i) use ($subscriptions) {
            $month = now()->subMonths($i);

            return (float) $subscriptions->filter(function ($subscription) use ($month) {
                $created = data_get($subscription, 'created_at');

                return $created && Carbon::parse($created)->lte($month->copy()->endOfMonth());
            })->where('status', 'active')->sum(fn ($s) => (float) data_get($s, 'plan.price', 0));
        })->reverse()->values()->all();
    }

    private function percentChange(float|int $current, float|int $previous): ?string
    {
        if ($previous <= 0) {
            return $current > 0 ? '+100%' : null;
        }

        $change = round((($current - $previous) / $previous) * 100, 1);

        return ($change >= 0 ? '+' : '').$change.'%';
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

    private function customerPublicId(string $internalKey): string
    {
        $hash = hash_hmac('sha256', $internalKey, (string) config('app.key'), true);

        return rtrim(strtr(substr(base64_encode($hash), 0, 16), '+/', '-_'), '=');
    }

    private function customerShowUrl(string $internalKey): string
    {
        return route('admin.billing.customers.show', [
            'customer' => $this->customerPublicId($internalKey),
        ]);
    }

    /**
     * @return array{label: string, url: string, method: string}
     */
    private function customerActionLink(string $label, string $internalKey): array
    {
        return [
            'label' => $label,
            'url' => $this->customerShowUrl($internalKey),
            'method' => 'get',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function customerKeyByPublicId(): array
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $map = [];
        foreach ($this->subscriptionsData() as $subscription) {
            $internalKey = $this->customerKeyForSubscription($subscription);
            $map[$this->customerPublicId($internalKey)] = $internalKey;
        }

        return $map;
    }

    private function resolveCustomerKey(string $param): ?string
    {
        if ($param === '') {
            return null;
        }

        if (str_contains($param, ':')) {
            return $param;
        }

        return $this->customerKeyByPublicId()[$param] ?? null;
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
            'subscriptions' => $customerSubscriptions->map(function ($s) use ($money) {
                $subscriptionId = data_get($s, 'id');

                return $this->withViewUrl([
                    'Subscription' => '#'.$subscriptionId,
                    'Plan' => data_get($s, 'plan.name', '—'),
                    'Status' => data_get($s, 'status', '—'),
                    'Amount' => $money((float) data_get($s, 'plan.price', 0)),
                    'Next Billing' => optional(data_get($s, 'next_billing_at'))->format('M d, Y') ?: '—',
                ], $subscriptionId ? route('admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null);
            })->values(),
            'invoices' => $invoices->map(function ($i) use ($money) {
                $invoiceId = data_get($i, 'id');

                return $this->withViewUrl([
                    'Invoice' => data_get($i, 'invoice_number', '—'),
                    'Amount Due' => $money((float) data_get($i, 'amount_due', 0)),
                    'Amount Paid' => $money((float) data_get($i, 'amount_paid', 0)),
                    'Balance' => $money((float) data_get($i, 'balance', 0)),
                    'Status' => data_get($i, 'status', '—'),
                    'Due Date' => optional(data_get($i, 'due_at'))->format('M d, Y') ?: '—',
                ], $invoiceId ? route('admin.billing.invoices.show', ['invoice' => $invoiceId]) : null);
            })->values(),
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
            'attempts' => $attempts->take(20)->map(function ($a) use ($money) {
                $invoiceId = data_get($a, 'billing_invoice_id');
                $subscriptionId = data_get($a, 'billing_subscription_id');
                $viewUrl = $invoiceId
                    ? route('admin.billing.invoices.show', ['invoice' => $invoiceId])
                    : ($subscriptionId ? route('admin.billing.subscriptions.show', ['subscription' => $subscriptionId]) : null);

                return $this->withViewUrl([
                    'Date' => optional(data_get($a, 'attempted_at'))->format('M d, Y H:i') ?: '—',
                    'Type' => data_get($a, 'attempt_type', '—'),
                    'Attempted' => $money((float) data_get($a, 'attempted_amount', 0)),
                    'Successful' => $money((float) data_get($a, 'successful_amount', 0)),
                    'Status' => data_get($a, 'status', '—'),
                    'Reason' => data_get($a, 'failure_reason', '—'),
                ], $viewUrl);
            })->values(),
            'timeline' => collect([
                'Customer profile created in billing engine.',
                'Mandate and payment method events appear here as activity is captured.',
                'Suspension, retry, and recovery events are shown for support audit trails.',
            ]),
        ];
    }
}
