<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users', fn(Blueprint $t)=>$t->string('theme',40)->default('meta-blue'));
  Schema::create('audit_logs', function(Blueprint $t){
   $t->id(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
   $t->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
   $t->string('action',80); $t->string('subject_type',80)->nullable(); $t->unsignedBigInteger('subject_id')->nullable();
   $t->json('meta')->nullable(); $t->string('ip',45)->nullable(); $t->timestamps();
   $t->index(['business_id','created_at'],'audit_biz_idx'); $t->index(['action','created_at'],'audit_action_idx');
  });
 }
 public function down(): void {
  Schema::dropIfExists('audit_logs');
  Schema::table('users', fn(Blueprint $t)=>$t->dropColumn('theme'));
 }
};
