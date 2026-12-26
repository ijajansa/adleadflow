<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('locale', 5)->default('en'));
        Schema::table('businesses', function (Blueprint $t) {
            $t->string('gstin', 20)->nullable();
            $t->decimal('low_balance_threshold', 12, 2)->default(500);
            $t->timestamp('wallet_low_alerted_at')->nullable();
        });
        Schema::table('meta_connections', function (Blueprint $t) {
            $t->string('meta_user_id')->nullable();
            $t->string('meta_user_name')->nullable();
            $t->string('instagram_id')->nullable();
            $t->text('page_access_token')->nullable();
            $t->json('scopes')->nullable();
            $t->json('available_pages')->nullable();
            $t->json('available_ad_accounts')->nullable();
            $t->json('available_instagram')->nullable();
            $t->timestamp('token_expires_at')->nullable();
            $t->timestamp('last_sync_at')->nullable();
            $t->string('last_sync_status')->nullable();
            $t->text('last_sync_error')->nullable();
        });
        Schema::table('campaigns', function (Blueprint $t) {
            $t->json('interest_ids')->nullable();
            $t->string('meta_status')->nullable();
            $t->string('sync_status')->default('not_synced');
            $t->text('sync_error')->nullable();
            $t->timestamp('last_synced_at')->nullable();
        });
        Schema::table('campaign_metrics', function (Blueprint $t) {
            $t->decimal('wallet_debit_amount', 12, 2)->default(0);
            $t->timestamp('wallet_debited_at')->nullable();
        });
        Schema::table('leads', function (Blueprint $t) {
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable();
            $t->index(['assigned_to', 'status'], 'leads_assign_idx');
        });
        Schema::table('notification_logs', function (Blueprint $t) {
            $t->string('provider_message_id')->nullable()->index('notif_provider_idx');
            $t->string('delivery_status')->nullable();
            $t->string('template_name')->nullable();
            $t->text('error')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('read_at')->nullable();
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->string('razorpay_order_id')->nullable()->unique('pay_rzp_order_uq');
            $t->string('razorpay_payment_id')->nullable()->unique('pay_rzp_pay_uq');
            $t->string('invoice_number')->nullable()->unique('pay_invoice_uq');
            $t->decimal('taxable_amount', 12, 2)->nullable();
            $t->decimal('gst_amount', 12, 2)->nullable();
            $t->timestamp('invoice_issued_at')->nullable();
            $t->json('meta')->nullable();
        });
        Schema::table('wallet_transactions', function (Blueprint $t) {
            $t->unique('reference', 'wallet_ref_uq');
        });
        Schema::create('whatsapp_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->unique('wa_set_biz_uq')->constrained('businesses')->cascadeOnDelete();
            $t->string('phone_number_id')->nullable();
            $t->string('waba_id')->nullable();
            $t->string('display_phone', 25)->nullable();
            $t->string('verified_name')->nullable();
            $t->text('access_token')->nullable();
            $t->string('template_name')->default('new_lead_alert');
            $t->string('template_language', 10)->default('en');
            $t->string('status')->default('not_configured');
            $t->text('last_error')->nullable();
            $t->timestamp('last_test_at')->nullable();
            $t->timestamps();
        });
        Schema::create('sync_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $t->string('type');
            $t->string('status');
            $t->text('message')->nullable();
            $t->unsignedInteger('records')->default(0);
            $t->timestamps();
            $t->index(['business_id', 'created_at'], 'sync_biz_created_idx');
            $t->index(['campaign_id'], 'sync_camp_idx');
        });
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique('plat_key_uq');
            $t->json('value')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('whatsapp_settings');
        foreach (['wallet_transactions' => ['wallet_ref_uq'], 'payments' => ['pay_rzp_order_uq', 'pay_rzp_pay_uq', 'pay_invoice_uq'],
                  'notification_logs' => ['notif_provider_idx'], 'leads' => ['leads_assign_idx']] as $table => $indexes) {
            foreach ($indexes as $index) {
                try { Schema::table($table, fn (Blueprint $t) => $t->dropUnique($index)); } catch (\Throwable $e) {}
                try { Schema::table($table, fn (Blueprint $t) => $t->dropIndex($index)); } catch (\Throwable $e) {}
            }
        }
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['razorpay_order_id','razorpay_payment_id','invoice_number','taxable_amount','gst_amount','invoice_issued_at','meta']));
        Schema::table('notification_logs', fn (Blueprint $t) => $t->dropColumn(['provider_message_id','delivery_status','template_name','error','delivered_at','read_at']));
        try { Schema::table('leads', fn (Blueprint $t) => $t->dropForeign(['assigned_to'])); } catch (\Throwable $e) {}
        try { Schema::table('leads', fn (Blueprint $t) => $t->dropIndex('leads_assign_idx')); } catch (\Throwable $e) {}
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn(['assigned_to','assigned_at']));
        Schema::table('campaign_metrics', fn (Blueprint $t) => $t->dropColumn(['wallet_debit_amount','wallet_debited_at']));
        Schema::table('campaigns', fn (Blueprint $t) => $t->dropColumn(['interest_ids','meta_status','sync_status','sync_error','last_synced_at']));
        Schema::table('meta_connections', fn (Blueprint $t) => $t->dropColumn(['meta_user_id','meta_user_name','instagram_id','page_access_token','scopes','available_pages','available_ad_accounts','available_instagram','token_expires_at','last_sync_at','last_sync_status','last_sync_error']));
        Schema::table('businesses', fn (Blueprint $t) => $t->dropColumn(['gstin','low_balance_threshold','wallet_low_alerted_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
    }
};
