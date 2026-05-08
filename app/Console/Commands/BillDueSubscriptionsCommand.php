<?php

namespace App\Console\Commands;

use App\Services\RecurringBillingService;
use Illuminate\Console\Command;

class BillDueSubscriptionsCommand extends Command
{
    protected $signature = 'billing:bill-due-subscriptions';
    protected $description = 'Run billing for due subscriptions';

    public function handle(RecurringBillingService $service): int
    {
        $s = $service->billDueSubscriptions();
        $this->line("active checked: {$s['checked']}");
        $this->line("invoices created: {$s['invoices_created']}");
        $this->line("full payments successful: {$s['full_payments_successful']}");
        $this->line("partial payments successful: {$s['partial_payments_successful']}");
        $this->line("failed payments: {$s['failed_payments']}");
        $this->line("suspended subscriptions: {$s['suspended_subscriptions']}");
        return self::SUCCESS;
    }
}
