<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('resellers', function(Blueprint $t){
   $t->id(); $t->string('name'); $t->string('email')->unique('reseller_email_uq'); $t->string('phone',20)->nullable();
   $t->string('code',30)->unique('reseller_code_uq'); $t->decimal('commission_percent',5,2)->default(20);
   $t->string('status',20)->default('active'); $t->string('payout_method',40)->nullable(); $t->string('payout_details')->nullable(); $t->timestamps();
  });
  Schema::table('users', function(Blueprint $t){ $t->foreignId('reseller_id')->nullable()->constrained('resellers')->nullOnDelete(); });
  Schema::table('businesses', function(Blueprint $t){
   $t->foreignId('reseller_id')->nullable()->constrained('resellers')->nullOnDelete();
   $t->decimal('commission_percent',5,2)->nullable();
   $t->index(['reseller_id','status'],'biz_reseller_idx');
  });
  Schema::create('reseller_earnings', function(Blueprint $t){
   $t->id(); $t->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
   $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
   $t->foreignId('payment_id')->unique('res_earn_pay_uq')->constrained('payments')->cascadeOnDelete();
   $t->decimal('base_amount',12,2); $t->decimal('commission_percent',5,2); $t->decimal('commission_amount',12,2);
   $t->string('status',20)->default('pending'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
   $t->index(['reseller_id','status'],'res_earn_idx');
  });
  Schema::create('reseller_payouts', function(Blueprint $t){
   $t->id(); $t->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
   $t->decimal('amount',12,2); $t->string('method',40)->default('bank'); $t->string('reference')->nullable();
   $t->string('status',20)->default('paid'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
   $t->index(['reseller_id','created_at'],'res_pay_idx');
  });
 }
 public function down(): void {
  Schema::dropIfExists('reseller_payouts'); Schema::dropIfExists('reseller_earnings');
  try{ Schema::table('businesses', fn(Blueprint $t)=>$t->dropForeign(['reseller_id'])); }catch(Throwable $e){}
  try{ Schema::table('businesses', fn(Blueprint $t)=>$t->dropIndex('biz_reseller_idx')); }catch(Throwable $e){}
  Schema::table('businesses', fn(Blueprint $t)=>$t->dropColumn(['reseller_id','commission_percent']));
  try{ Schema::table('users', fn(Blueprint $t)=>$t->dropForeign(['reseller_id'])); }catch(Throwable $e){}
  Schema::table('users', fn(Blueprint $t)=>$t->dropColumn('reseller_id'));
  Schema::dropIfExists('resellers');
 }
};
