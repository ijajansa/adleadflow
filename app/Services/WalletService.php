<?php
namespace App\Services;

use App\Models\Business;
use App\Models\CampaignMetric;
use App\Models\NotificationLog;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Wallet auto-debit for daily ad spend.
 * Idempotent per campaign-metric: wallet_debited_at marks a metric settled,
 * and the wallet transaction reference is unique per campaign+date.
 * Only LIVE campaign spend is debited — simulator spend is demo money.
 * Low balance: when balance falls below the business threshold, active
 * campaigns are paused (locally + Meta via MetaSyncService) and the owner
 * is alerted once per day.
 */
class WalletService
{
    public function __construct(private MetaSyncService $sync) {}

    public function debitDailySpend(Business $business): array
    {
        $metrics = CampaignMetric::whereHas('campaign', fn ($q) => $q->where('business_id', $business->id)->where('mode', 'live'))
            ->where('spend', '>', 0)->whereNull('wallet_debited_at')
            ->orderBy('metric_date')->orderBy('id')->get();

        $debited = 0.0; $count = 0; $shortfall = 0.0;
        foreach ($metrics as $metric) {
            $due = round((float) $metric->spend - (float) $metric->wallet_debit_amount, 2);
            if ($due <= 0) { $metric->update(['wallet_debited_at' => now()]); continue; }
            DB::transaction(function () use ($business, $metric, $due, &$debited, &$count, &$shortfall) {
                $biz = Business::lockForUpdate()->find($business->id);
                $pay = min($due, max(0, (float) $biz->wallet_balance));
                if ($pay > 0) {
                    $biz->decrement('wallet_balance', $pay);
                    WalletTransaction::firstOrCreate(
                        ['reference' => 'ad_spend:' . $metric->campaign_id . ':' . $metric->metric_date->toDateString()],
                        ['business_id' => $biz->id, 'type' => 'debit', 'amount' => $pay,
                         'balance_after' => $biz->fresh()->wallet_balance,
                         'reason' => 'Ad spend ' . $metric->metric_date->format('d M') . ' — ' . ($metric->campaign?->headline ?? 'ad')]
                    );
                    $debited += $pay; $count++;
                }
                $metric->update([
                    'wallet_debit_amount' => (float) $metric->wallet_debit_amount + $pay,
                    'wallet_debited_at' => $pay >= $due ? now() : null,
                ]);
                if ($pay < $due) $shortfall += ($due - $pay);
            });
        }

        $paused = $this->enforceLowBalance($business->fresh());
        return ['debited' => round($debited, 2), 'transactions' => $count,
                'shortfall' => round($shortfall, 2), 'paused' => $paused,
                'balance' => (float) $business->fresh()->wallet_balance];
    }

    /** Pause active campaigns when wallet is below threshold; alert owner once/day. */
    public function enforceLowBalance(Business $business): int
    {
        $threshold = (float) ($business->low_balance_threshold ?: config('adleadflow.low_balance_threshold', 500));
        if ((float) $business->wallet_balance >= $threshold) {
            if ($business->wallet_low_alerted_at) $business->update(['wallet_low_alerted_at' => null]);
            return 0;
        }
        $paused = 0;
        foreach ($business->campaigns()->where('status', 'active')->get() as $c) {
            $c->update(['status' => 'paused']);
            $this->sync->pushStatus($c, 'paused');
            $paused++;
        }
        if (!$business->wallet_low_alerted_at || $business->wallet_low_alerted_at->lt(now()->startOfDay())) {
            $to = preg_replace('/\D/', '', $business->whatsapp_number);
            if (strlen($to) === 10) $to = '91' . $to;
            NotificationLog::create([
                'business_id' => $business->id, 'channel' => 'whatsapp', 'to_number' => $to,
                'message' => "⚠️ Wallet balance kam hai (₹" . number_format($business->wallet_balance) . "). "
                    . "Ads pause kar diye gaye hain. Wallet recharge karo, phir ad dobara start karo.",
                'status' => 'simulated', 'delivery_status' => 'simulated',
                'wa_link' => 'https://wa.me/' . $to,
            ]);
            $business->update(['wallet_low_alerted_at' => now()]);
        }
        return $paused;
    }
}
