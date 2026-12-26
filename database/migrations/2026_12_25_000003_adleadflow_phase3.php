<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('businesses', function(Blueprint $t){
   $t->boolean('auto_apply_enabled')->default(false);
   $t->boolean('weekly_report_enabled')->default(true);
   $t->boolean('followup_reminders_enabled')->default(true);
   $t->unsignedSmallInteger('followup_after_hours')->default(4);
  });
  Schema::table('automation_rules', function(Blueprint $t){
   $t->boolean('auto_apply')->default(false);
   $t->unsignedSmallInteger('cooldown_hours')->default(24);
   $t->timestamp('last_auto_applied_at')->nullable();
  });
  Schema::table('leads', function(Blueprint $t){
   $t->unsignedTinyInteger('score')->default(0);
   $t->string('score_label',20)->default('cold');
   $t->foreignId('duplicate_of_id')->nullable()->constrained('leads')->nullOnDelete();
   $t->boolean('is_duplicate')->default(false);
   $t->timestamp('followup_due_at')->nullable();
   $t->timestamp('followup_reminded_at')->nullable();
   $t->timestamp('last_contacted_at')->nullable();
   $t->index(['business_id','phone','created_at'],'leads_dup_idx');
   $t->index(['business_id','score'],'leads_score_idx');
   $t->index(['status','followup_due_at'],'leads_follow_idx');
  });
  Schema::create('automation_runs', function(Blueprint $t){
   $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
   $t->string('kind',60); $t->string('dedupe_key')->unique('auto_run_dedupe_uq');
   $t->json('payload')->nullable(); $t->timestamp('ran_at')->nullable(); $t->timestamps();
   $t->index(['business_id','kind'],'auto_run_biz_idx');
  });
  Schema::create('weekly_reports', function(Blueprint $t){
   $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
   $t->date('week_start'); $t->date('week_end'); $t->json('payload');
   $t->string('whatsapp_status',30)->default('pending'); $t->string('email_status',30)->default('pending');
   $t->timestamp('sent_at')->nullable(); $t->timestamps();
   $t->unique(['business_id','week_start'],'weekly_biz_week_uq');
  });
 }
 public function down(): void {
  Schema::dropIfExists('weekly_reports'); Schema::dropIfExists('automation_runs');
  try{ Schema::table('leads', fn(Blueprint $t)=>$t->dropForeign(['duplicate_of_id'])); }catch(Throwable $e){}
  foreach(['leads_dup_idx','leads_score_idx','leads_follow_idx'] as $i){ try{ Schema::table('leads', fn(Blueprint $t)=>$t->dropIndex($i)); }catch(Throwable $e){} }
  Schema::table('leads', fn(Blueprint $t)=>$t->dropColumn(['score','score_label','duplicate_of_id','is_duplicate','followup_due_at','followup_reminded_at','last_contacted_at']));
  Schema::table('automation_rules', fn(Blueprint $t)=>$t->dropColumn(['auto_apply','cooldown_hours','last_auto_applied_at']));
  Schema::table('businesses', fn(Blueprint $t)=>$t->dropColumn(['auto_apply_enabled','weekly_report_enabled','followup_reminders_enabled','followup_after_hours']));
 }
};
