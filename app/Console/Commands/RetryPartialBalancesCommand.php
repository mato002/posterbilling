<?php

namespace App\Console\Commands;

use App\Services\RecurringBillingService;
use Illuminate\Console\Command;

class RetryPartialBalancesCommand extends Command
{
    protected $signature = 'billing:retry-partial-balances';
    protected $description = 'Retry outstanding partial balances';

    public function handle(RecurringBillingService $service): int
    {
        $s = $service->retryPartialBalances();
        $this->line("invoices checked: {$s['checked']}");
        $this->line("partial payments successful: {$s['partial_payments_successful']}");
        $this->line("failed payments: {$s['failed_payments']}");
        return self::SUCCESS;
    }
}
