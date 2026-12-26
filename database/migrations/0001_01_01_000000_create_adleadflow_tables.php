<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique('plans_slug_uq'); $t->string('name');
            $t->decimal('price_monthly', 10, 2)->default(0); $t->unsignedInteger('max_active_campaigns')->default(1);
            $t->unsignedInteger('max_leads_month')->default(50); $t->json('features')->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('businesses', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('category')->default('salon'); $t->string('city');
            $t->string('whatsapp_number', 20); $t->string('plan_slug')->default('trial');
            $t->timestamp('trial_ends_at')->nullable(); $t->timestamp('plan_expires_at')->nullable();
            $t->decimal('wallet_balance', 12, 2)->default(0); $t->string('status')->default('active');
            $t->timestamps(); $t->index(['plan_slug'], 'biz_plan_idx'); $t->index(['city'], 'biz_city_idx');
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $t->string('name'); $t->string('email')->unique('users_email_uq'); $t->string('phone', 20)->nullable();
            $t->string('role')->default('owner'); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->rememberToken(); $t->timestamps();
            $t->index(['business_id', 'role'], 'users_biz_role_idx');
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary(); $t->string('token'); $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary(); $t->foreignId('user_id')->nullable()->index('sess_user_idx');
            $t->string('ip_address', 45)->nullable(); $t->text('user_agent')->nullable();
            $t->longText('payload'); $t->integer('last_activity')->index('sess_activity_idx');
        });
        Schema::create('cache', function (Blueprint $t) { $t->string('key')->primary(); $t->mediumText('value'); $t->integer('expiration'); });
        Schema::create('cache_locks', function (Blueprint $t) { $t->string('key')->primary(); $t->string('owner'); $t->integer('expiration'); });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id(); $t->string('queue')->index('jobs_queue_idx'); $t->longText('payload');
            $t->unsignedTinyInteger('attempts'); $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at'); $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id(); $t->string('uuid')->unique('failed_uuid_uq'); $t->text('connection'); $t->text('queue');
            $t->longText('payload'); $t->longText('exception'); $t->timestamp('failed_at')->useCurrent();
        });
        Schema::create('meta_connections', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->unique('meta_conn_biz_uq')->constrained('businesses')->cascadeOnDelete();
            $t->string('mode')->default('own'); // own | agency
            $t->string('page_id')->nullable(); $t->string('page_name')->nullable();
            $t->string('instagram_username')->nullable(); $t->string('ad_account_id')->nullable();
            $t->text('access_token')->nullable(); // encrypted cast
            $t->string('status')->default('not_connected'); // not_connected|simulator|connected|error
            $t->timestamp('connected_at')->nullable(); $t->timestamps();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name'); $t->string('headline'); $t->text('offer_text')->nullable();
            $t->string('media_path')->nullable(); $t->string('media_type')->default('photo');
            $t->string('city'); $t->string('pincode', 10)->nullable(); $t->unsignedInteger('radius_km')->default(10);
            $t->unsignedInteger('age_min')->default(18); $t->unsignedInteger('age_max')->default(45);
            $t->string('gender')->default('all'); $t->json('interests')->nullable();
            $t->decimal('daily_budget', 10, 2); $t->unsignedInteger('days')->default(7);
            $t->decimal('total_budget', 12, 2); $t->unsignedInteger('est_leads_min')->default(0);
            $t->unsignedInteger('est_leads_max')->default(0); $t->string('whatsapp_number', 20);
            $t->json('questions')->nullable(); $t->string('status')->default('active'); // draft|active|paused|ended
            $t->string('mode')->default('simulator'); // simulator|live
            $t->string('meta_campaign_id')->nullable(); $t->string('meta_adset_id')->nullable(); $t->string('meta_ad_id')->nullable();
            $t->decimal('spend', 12, 2)->default(0); $t->unsignedBigInteger('impressions')->default(0);
            $t->unsignedBigInteger('clicks')->default(0); $t->unsignedInteger('leads_count')->default(0);
            $t->timestamp('launched_at')->nullable(); $t->timestamps();
            $t->index(['business_id', 'status'], 'camp_biz_status_idx'); $t->index(['business_id', 'created_at'], 'camp_biz_created_idx');
        });
        Schema::create('campaign_metrics', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $t->date('metric_date'); $t->unsignedBigInteger('impressions')->default(0);
            $t->unsignedBigInteger('clicks')->default(0); $t->decimal('spend', 12, 2)->default(0);
            $t->unsignedInteger('leads')->default(0); $t->timestamps();
            $t->unique(['campaign_id', 'metric_date'], 'camp_metric_day_uq');
        });
        Schema::create('leads', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $t->string('name'); $t->string('phone', 20); $t->string('city')->nullable();
            $t->json('answers')->nullable(); $t->string('status')->default('new'); // new|contacted|converted|lost
            $t->string('source')->default('simulator'); $t->string('meta_lead_id')->nullable()->unique('leads_meta_uq');
            $t->timestamp('whatsapp_sent_at')->nullable(); $t->timestamps();
            $t->index(['business_id', 'status'], 'leads_biz_status_idx'); $t->index(['business_id', 'created_at'], 'leads_biz_created_idx');
            $t->index(['campaign_id'], 'leads_camp_idx');
        });
        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->string('channel')->default('whatsapp'); $t->string('to_number', 20);
            $t->text('message'); $t->string('status')->default('simulated'); // simulated|queued|sent|failed
            $t->text('wa_link')->nullable(); $t->timestamps(); $t->index(['business_id', 'created_at'], 'notif_biz_created_idx');
        });
        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->string('type'); $t->decimal('amount', 12, 2); $t->decimal('balance_after', 12, 2);
            $t->string('reason'); $t->string('reference')->nullable(); $t->timestamps();
            $t->index(['business_id', 'created_at'], 'wallet_biz_created_idx');
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->string('purpose'); $t->string('plan_slug')->nullable(); $t->decimal('amount', 12, 2);
            $t->string('gateway')->default('test'); $t->string('gateway_ref')->nullable()->unique('pay_ref_uq');
            $t->string('status')->default('paid'); $t->timestamps(); $t->index(['business_id', 'created_at'], 'pay_biz_created_idx');
        });
        Schema::create('automation_rules', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->string('name'); $t->string('type'); $t->decimal('threshold', 12, 2)->default(0);
            $t->decimal('action_value', 12, 2)->default(20); $t->boolean('enabled')->default(true);
            $t->timestamp('last_run_at')->nullable(); $t->timestamps(); $t->index(['business_id'], 'rules_biz_idx');
        });
        Schema::create('automation_suggestions', function (Blueprint $t) {
            $t->id(); $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $t->string('type'); $t->string('title'); $t->text('message'); $t->json('action')->nullable();
            $t->string('status')->default('pending'); $t->timestamps();
            $t->index(['business_id', 'status'], 'sugg_biz_status_idx');
        });
    }
    public function down(): void
    {
        foreach (['automation_suggestions','automation_rules','payments','wallet_transactions','notification_logs','leads','campaign_metrics','campaigns','meta_connections','failed_jobs','jobs','cache_locks','cache','sessions','password_reset_tokens','users','businesses','plans'] as $t) Schema::dropIfExists($t);
    }
};
