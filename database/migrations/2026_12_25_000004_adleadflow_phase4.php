<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('ad_templates', function(Blueprint $t){
   $t->id(); $t->foreignId('business_id')->nullable()->constrained('businesses')->cascadeOnDelete();
   $t->string('category',40); $t->string('name'); $t->string('headline'); $t->text('offer_text')->nullable();
   $t->string('image_path')->nullable(); $t->string('gradient',80)->nullable(); $t->string('emoji',10)->nullable();
   $t->json('interests')->nullable(); $t->json('questions')->nullable(); $t->string('cta',60)->default('Chat on WhatsApp');
   $t->boolean('is_system')->default(false); $t->boolean('is_active')->default(true); $t->timestamps();
   $t->index(['category','is_active'],'tpl_cat_idx'); $t->index(['business_id'],'tpl_biz_idx');
  });
  Schema::create('ab_tests', function(Blueprint $t){
   $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
   $t->string('name'); $t->foreignId('campaign_a_id')->constrained('campaigns')->cascadeOnDelete();
   $t->foreignId('campaign_b_id')->constrained('campaigns')->cascadeOnDelete();
   $t->foreignId('winner_campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
   $t->string('status',20)->default('running'); $t->unsignedSmallInteger('min_leads')->default(20);
   $t->boolean('pause_loser')->default(false); $t->text('decision_note')->nullable();
   $t->timestamp('started_at')->nullable(); $t->timestamp('ended_at')->nullable(); $t->timestamps();
   $t->index(['business_id','status'],'ab_biz_status_idx');
  });
  Schema::table('campaigns', function(Blueprint $t){
   $t->foreignId('template_id')->nullable()->constrained('ad_templates')->nullOnDelete();
   $t->foreignId('ab_test_id')->nullable()->constrained('ab_tests')->nullOnDelete();
   $t->string('variant_label',10)->nullable();
  });
 }
 public function down(): void {
  foreach(['template_id','ab_test_id'] as $c){ try{ Schema::table('campaigns', fn(Blueprint $t)=>$t->dropForeign([$c])); }catch(Throwable $e){} }
  Schema::table('campaigns', fn(Blueprint $t)=>$t->dropColumn(['template_id','ab_test_id','variant_label']));
  Schema::dropIfExists('ab_tests'); Schema::dropIfExists('ad_templates');
 }
};
