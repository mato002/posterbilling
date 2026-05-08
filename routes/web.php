<?php

use App\Http\Controllers\BillingPaymentCallbackController;
use App\Http\Controllers\BillingPlanController;
use App\Http\Controllers\BillingSubscriptionController;
use App\Http\Controllers\AdminBillingController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/billing/subscribe', [BillingSubscriptionController::class, 'create'])->name('billing.subscribe');
Route::post('/billing/subscribe', [BillingSubscriptionController::class, 'store'])->name('billing.subscribe.store');
Route::get('/billing/payment/callback', [BillingPaymentCallbackController::class, 'handleCardVerificationCallback'])->name('billing.payment.callback');
Route::post('/billing/payment/webhook', [BillingPaymentCallbackController::class, 'handleChargeCallback'])->name('billing.payment.webhook');
Route::view('/billing/subscribe/success', 'billing.subscribe.success')->name('billing.subscribe.success');

Route::prefix('admin/billing')->middleware('auth')->group(function () {
    Route::get('/', [AdminBillingController::class, 'dashboard'])->name('admin.billing.dashboard');
    Route::get('customers', [AdminBillingController::class, 'customers'])->name('admin.billing.customers.index');
    Route::get('customers/{customer}', [AdminBillingController::class, 'customerShow'])->name('admin.billing.customers.show');

    Route::get('plans', [AdminBillingController::class, 'plans'])->name('admin.billing.plans.index');
    Route::get('plans/create', [AdminBillingController::class, 'planCreate'])->name('admin.billing.plans.create');
    Route::get('plans/{plan}/edit', [AdminBillingController::class, 'planEdit'])->name('admin.billing.plans.edit');
    Route::post('plans', [BillingPlanController::class, 'store'])->name('admin.billing.plans.store');
    Route::put('plans/{plan}', [BillingPlanController::class, 'update'])->name('admin.billing.plans.update');
    Route::patch('plans/{plan}', [BillingPlanController::class, 'update']);
    Route::delete('plans/{plan}', [BillingPlanController::class, 'destroy'])->name('admin.billing.plans.destroy');

    Route::get('subscriptions', [AdminBillingController::class, 'subscriptions'])->name('admin.billing.subscriptions.index');
    Route::get('subscriptions/{subscription}', [AdminBillingController::class, 'subscriptionShow'])->name('admin.billing.subscriptions.show');
    Route::post('subscriptions/{billingSubscription}/cancel', [BillingSubscriptionController::class, 'cancel'])->name('admin.billing.subscriptions.cancel');
    Route::post('subscriptions/{billingSubscription}/suspend', [BillingSubscriptionController::class, 'suspend'])->name('admin.billing.subscriptions.suspend');
    Route::post('subscriptions/{billingSubscription}/reactivate', [BillingSubscriptionController::class, 'reactivate'])->name('admin.billing.subscriptions.reactivate');

    Route::get('invoices', [AdminBillingController::class, 'invoices'])->name('admin.billing.invoices.index');
    Route::get('invoices/{invoice}', [AdminBillingController::class, 'invoiceShow'])->name('admin.billing.invoices.show');

    Route::get('payments/attempts', [AdminBillingController::class, 'paymentAttempts'])->name('admin.billing.payments.attempts');
    Route::get('payments/successful', [AdminBillingController::class, 'successfulPayments'])->name('admin.billing.payments.successful');
    Route::get('payments/failed', [AdminBillingController::class, 'failedPayments'])->name('admin.billing.payments.failed');
    Route::get('payments/partial', [AdminBillingController::class, 'partialPayments'])->name('admin.billing.payments.partial');
    Route::get('payments/retry-queue', [AdminBillingController::class, 'retryQueue'])->name('admin.billing.payments.retry_queue');

    Route::get('payment-methods', [AdminBillingController::class, 'paymentMethods'])->name('admin.billing.payment_methods.index');
    Route::get('mandates', [AdminBillingController::class, 'mandates'])->name('admin.billing.mandates.index');
    Route::get('payment-methods/expired', [AdminBillingController::class, 'expiredCards'])->name('admin.billing.payment_methods.expired');

    Route::get('collections/due-today', [AdminBillingController::class, 'dueToday'])->name('admin.billing.collections.due_today');
    Route::get('collections/overdue', [AdminBillingController::class, 'overdue'])->name('admin.billing.collections.overdue');
    Route::get('collections/suspended', [AdminBillingController::class, 'suspended'])->name('admin.billing.collections.suspended');
    Route::get('collections/recovered', [AdminBillingController::class, 'recovered'])->name('admin.billing.collections.recovered');

    Route::get('integrations/gateways', [AdminBillingController::class, 'gateways'])->name('admin.billing.integrations.gateways');
    Route::get('integrations/webhooks', [AdminBillingController::class, 'webhooks'])->name('admin.billing.integrations.webhooks');
    Route::get('integrations/api-keys', [AdminBillingController::class, 'apiKeys'])->name('admin.billing.integrations.api_keys');

    Route::get('reports/revenue', [AdminBillingController::class, 'revenueReport'])->name('admin.billing.reports.revenue');
    Route::get('reports/recurring-revenue', [AdminBillingController::class, 'recurringRevenueReport'])->name('admin.billing.reports.recurring_revenue');
    Route::get('reports/failed-payments', [AdminBillingController::class, 'failedPaymentReport'])->name('admin.billing.reports.failed_payments');
    Route::get('reports/churn', [AdminBillingController::class, 'churnReport'])->name('admin.billing.reports.churn');

    Route::get('settings', [AdminBillingController::class, 'settings'])->name('admin.billing.settings');
    Route::post('actions/run', [AdminBillingController::class, 'action'])->name('admin.billing.actions.run');

});

require __DIR__.'/auth.php';
