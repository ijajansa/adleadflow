<?php
namespace App\Services;
use App\Models\Payment;
use App\Models\ResellerEarning;
use Illuminate\Support\Facades\Schema;
class ResellerService {
 public function accrue(Payment $payment): ?ResellerEarning {
  // Commission is earned only on the plan/platform fee. Wallet recharges are
  // the client's Meta ad budget passing through, so they earn no commission.
  if ($payment->status!=='paid' || $payment->purpose!=='plan' || !Schema::hasTable('reseller_earnings')) return null;
  $business=$payment->business;
  if (!$business?->reseller_id) return null;
  $percent=(float)($business->commission_percent ?? $business->reseller?->commission_percent ?? 20);
  return ResellerEarning::firstOrCreate(['payment_id'=>$payment->id],[
   'reseller_id'=>$business->reseller_id,'business_id'=>$business->id,'base_amount'=>$payment->amount,
   'commission_percent'=>$percent,'commission_amount'=>round((float)$payment->amount*$percent/100,2),'status'=>'pending']);
 }
 public function accrueAll(): int {
  $this->reconcileUnpaidNonPlanCommissions();
  $n=0;
  foreach(Payment::where('status','paid')->where('purpose','plan')->get() as $p){ if($this->accrue($p)?->wasRecentlyCreated) $n++; }
  return $n;
 }
 /**
  * Remove still-unpaid commission rows created for wallet (or any non-plan)
  * payments under the old rule. Already-paid rows are left untouched as
  * historical payouts; they cannot be clawed back automatically.
  */
 public function reconcileUnpaidNonPlanCommissions(): int {
  if (!Schema::hasTable('reseller_earnings') || !Schema::hasTable('payments')) return 0;
  return ResellerEarning::where('status','pending')
   ->whereIn('payment_id', Payment::where('purpose','<>','plan')->select('id'))
   ->delete();
 }
}
