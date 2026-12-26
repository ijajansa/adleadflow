<?php
namespace App\Console\Commands;

use App\Models\Business;
use App\Services\WalletService;
use Illuminate\Console\Command;

class AdLeadFlowWalletDebit extends Command
{
    protected $signature = 'adleadflow:wallet-debit {--business=}';
    protected $description = 'Debit wallet for daily ad spend; pause ads + alert when balance is low (idempotent).';

    public function handle(WalletService $wallet): int
    {
        $query = Business::where('status', 'active');
        if ($id = $this->option('business')) $query->where('id', $id);
        foreach ($query->get() as $business) {
            $r = $wallet->debitDailySpend($business);
            $this->info("#{$business->id} {$business->name}: debited ₹{$r['debited']} ({$r['transactions']} txn), "
                . "shortfall ₹{$r['shortfall']}, paused {$r['paused']} ad(s), balance ₹{$r['balance']}");
        }
        return self::SUCCESS;
    }
}
