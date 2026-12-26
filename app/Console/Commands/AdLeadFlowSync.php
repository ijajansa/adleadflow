<?php
namespace App\Console\Commands;

use App\Models\Business;
use App\Services\InsightService;
use App\Services\MetaSyncService;
use App\Services\SimulatorService;
use App\Services\WalletService;
use Illuminate\Console\Command;

class AdLeadFlowSync extends Command
{
    protected $signature = 'adleadflow:sync {--business= : Only this business id} {--days=7}';
    protected $description = 'Sync live Meta insights/status, debit wallet for ad spend, run automation checks (idempotent).';

    public function handle(MetaSyncService $sync, WalletService $wallet, InsightService $insights): int
    {
        $query = Business::where('status', 'active');
        if ($id = $this->option('business')) $query->where('id', $id);
        foreach ($query->get() as $business) {
            $result = $sync->syncInsights($business, (int) $this->option('days'));
            $debit = $wallet->debitDailySpend($business);
            $insights->runChecks($business);
            $this->info("#{$business->id} {$business->name}: sync={$result['status']} records={$result['records']} "
                . "debited=₹{$debit['debited']} shortfall=₹{$debit['shortfall']} paused={$debit['paused']} balance=₹{$debit['balance']}");
        }
        return self::SUCCESS;
    }
}
