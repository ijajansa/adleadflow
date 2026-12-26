<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  // Reseller commission now applies only to plan/platform fees. Wallet
  // recharges are client Meta ad budget, so remove any still-unpaid
  // commission accrued on wallet/non-plan payments under the old rule.
  // Already-paid earnings are historical payouts and are left untouched.
  if (!Schema::hasTable('reseller_earnings') || !Schema::hasTable('payments')) return;
  DB::table('reseller_earnings')
   ->where('status','pending')
   ->whereIn('payment_id', DB::table('payments')->where('purpose','<>','plan')->select('id'))
   ->delete();
 }
 public function down(): void {
  // Deleted unpaid wallet commissions are intentionally not restored:
  // wallet recharge earns no reseller commission.
 }
};
