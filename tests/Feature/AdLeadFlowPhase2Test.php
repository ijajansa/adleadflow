<?php
namespace Tests\Feature;

use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\Lead;
use App\Models\MetaConnection;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WhatsAppSetting;
use App\Services\MetaOAuthService;
use App\Services\MetaSyncService;
use App\Services\RazorpayService;
use App\Services\WalletService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdLeadFlowPhase2Test extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private User $owner;
    private MetaConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            ['slug' => 'trial', 'name' => 'Free Trial', 'price_monthly' => 0, 'max_active_campaigns' => 1, 'max_leads_month' => 50],
            ['slug' => 'basic', 'name' => 'Basic', 'price_monthly' => 499, 'max_active_campaigns' => 3, 'max_leads_month' => 300],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 999, 'max_active_campaigns' => 10, 'max_leads_month' => 2000],
        ] as $p) Plan::create($p);
        $this->business = Business::create([
            'name' => 'Glow Studio Salon', 'category' => 'salon', 'city' => 'Satna',
            'whatsapp_number' => '9876543210', 'plan_slug' => 'pro',
            'plan_expires_at' => now()->addMonth(), 'wallet_balance' => 2500,
            'low_balance_threshold' => 500,
        ]);
        $this->owner = User::create([
            'business_id' => $this->business->id, 'name' => 'Priya', 'email' => 'owner@test.in',
            'phone' => '9876543210', 'role' => 'owner', 'password' => 'password',
        ]);
        $this->conn = MetaConnection::create(['business_id' => $this->business->id, 'status' => 'simulator']);
        config(['adleadflow.meta.app_id' => '123456', 'adleadflow.meta.app_secret' => 'test-secret',
                'adleadflow.meta.simulator' => false]);
    }

    private function campaign(array $over = []): Campaign
    {
        return Campaign::create(array_merge([
            'business_id' => $this->business->id, 'name' => 'Test Ad', 'headline' => 'Haircut ₹199',
            'city' => 'Satna', 'radius_km' => 10, 'age_min' => 18, 'age_max' => 45, 'gender' => 'all',
            'interests' => ['Beauty parlour'], 'daily_budget' => 300, 'days' => 7, 'total_budget' => 2100,
            'whatsapp_number' => '9876543210', 'questions' => ['Which service?'],
            'status' => 'active', 'mode' => 'simulator',
        ], $over));
    }

    private function connectLive(): void
    {
        $this->conn->update(['status' => 'connected', 'page_id' => '111', 'page_name' => 'Glow Page',
            'ad_account_id' => 'act_999', 'connected_at' => now(), 'token_expires_at' => now()->addDays(50)]);
        $this->conn->access_token = 'live-token';
        $this->conn->page_access_token = 'page-token';
        $this->conn->save();
        $this->conn->refresh();
    }

    public function test_oauth_dialog_url_and_state_protection(): void
    {
        $oauth = app(MetaOAuthService::class);
        $url = $oauth->dialogUrl('state-abc');
        $this->assertStringContainsString('facebook.com', $url);
        $this->assertStringContainsString('client_id=123456', $url);
        $this->assertStringContainsString('ads_management', urldecode($url));
        $this->assertStringContainsString('leads_retrieval', urldecode($url));
        $this->assertStringContainsString('state=state-abc', $url);

        // Start stores state and redirects away to Facebook.
        $this->actingAs($this->owner)->get('/meta-connect/oauth/start')
            ->assertRedirectContains('facebook.com');
        // Callback with wrong state is rejected.
        $this->actingAs($this->owner)->withSession(['meta_oauth_state' => 'right-state'])
            ->get('/meta-connect/oauth/callback?code=xyz&state=wrong')
            ->assertRedirect('/meta-connect')->assertSessionHas('error');
    }

    public function test_oauth_callback_exchanges_code_long_lived_and_fetches_assets(): void
    {
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::sequence()
                ->push(['access_token' => 'short-token', 'expires_in' => 3600])
                ->push(['access_token' => 'long-token', 'expires_in' => 5184000]),
            'graph.facebook.com/*/me/accounts*' => Http::response(['data' => [[
                'id' => '111', 'name' => 'Glow Page', 'access_token' => 'page-token',
                'instagram_business_account' => ['id' => '222', 'username' => 'glow.satna'],
            ]]]),
            'graph.facebook.com/*/me/adaccounts*' => Http::response(['data' => [[
                'id' => 'act_999', 'name' => 'Glow Ads', 'account_id' => '999', 'currency' => 'INR',
            ]]]),
            'graph.facebook.com/*/me*' => Http::response(['id' => '555', 'name' => 'Priya Sharma']),
        ]);
        $this->actingAs($this->owner)
            ->withSession(['meta_oauth_state' => 'good-state', 'meta_oauth_business_id' => $this->business->id])
            ->get('/meta-connect/oauth/callback?code=auth-code&state=good-state')
            ->assertRedirect('/meta-connect')->assertSessionHas('success');

        $conn = $this->conn->fresh();
        $this->assertSame('connected', $conn->status);
        $this->assertSame('long-token', $conn->access_token);
        $this->assertSame('Priya Sharma', $conn->meta_user_name);
        $this->assertSame('111', $conn->page_id);
        $this->assertSame('act_999', $conn->ad_account_id);
        $this->assertSame('222', $conn->instagram_id);
        $this->assertNotNull($conn->token_expires_at);
        // Token encrypted at rest.
        $raw = \DB::table('meta_connections')->value('access_token');
        $this->assertNotSame('long-token', $raw);
    }

    public function test_select_assets_and_disconnect_and_token_warning(): void
    {
        $this->connectLive();
        $this->conn->update(['available_pages' => [['id' => '333', 'name' => 'New Page', 'access_token' => 'pt2']],
            'available_ad_accounts' => [['id' => 'act_777', 'name' => 'New Ads']],
            'token_expires_at' => now()->addDays(3)]);
        $this->actingAs($this->owner)->post('/meta-connect/assets', [
            'page_id' => '333', 'ad_account_id' => 'act_777', 'mode' => 'agency',
        ])->assertSessionHas('success');
        $conn = $this->conn->fresh();
        $this->assertSame('New Page', $conn->page_name);
        $this->assertSame('agency', $conn->mode);
        $this->assertNotNull(app(MetaOAuthService::class)->tokenWarning($conn));

        $this->actingAs($this->owner)->post('/meta-connect/disconnect')->assertSessionHas('success');
        $conn->refresh();
        $this->assertSame('not_connected', $conn->status);
        $this->assertNull($conn->access_token);
    }

    public function test_insights_sync_idempotent_and_status_budget_push(): void
    {
        $this->connectLive();
        $c = $this->campaign(['mode' => 'live', 'meta_campaign_id' => 'mc1', 'meta_adset_id' => 'ms1', 'meta_ad_id' => 'ma1']);
        Http::fake([
            'graph.facebook.com/*/ma1/insights*' => Http::response(['data' => [
                ['date_start' => now()->subDay()->toDateString(), 'impressions' => '1000', 'clicks' => '40', 'spend' => '300.50',
                 'actions' => [['action_type' => 'lead', 'value' => '6']]],
                ['date_start' => now()->toDateString(), 'impressions' => '800', 'clicks' => '30', 'spend' => '250',
                 'actions' => [['action_type' => 'onsite_conversion.lead_grouped', 'value' => '4']]],
            ]]),
            'graph.facebook.com/*/mc1*' => Http::response(['status' => 'ACTIVE', 'effective_status' => 'ACTIVE']),
            'graph.facebook.com/*/ms1*' => Http::response(['success' => true]),
        ]);
        $sync = app(MetaSyncService::class);
        $r1 = $sync->syncInsights($this->business);
        $this->assertSame('ok', $r1['status']);
        $this->assertSame(2, $r1['records']);
        // Second sync: same rows upserted, totals do not double.
        $sync->syncInsights($this->business);
        $c->refresh();
        $this->assertSame(550.50, (float) $c->spend);
        $this->assertSame(1800, (int) $c->impressions);
        $this->assertSame(2, CampaignMetric::where('campaign_id', $c->id)->count());
        $this->assertSame('ACTIVE', $c->meta_status);
        $this->assertNull($sync->pushStatus($c, 'paused'));
        $this->assertNull($sync->pushBudget($c, 500));
        Http::assertSent(fn ($req) => str_contains($req->url(), '/ms1') && $req['daily_budget'] === 50000);
    }

    public function test_interest_resolution_and_lead_fetch(): void
    {
        $this->connectLive();
        $c = $this->campaign(['mode' => 'live', 'meta_ad_id' => 'ma1']);
        Http::fake([
            'graph.facebook.com/*/search*' => Http::response(['data' => [['id' => '600313', 'name' => 'Beauty parlour']]]),
            'graph.facebook.com/*/leadgen123*' => Http::response(['field_data' => [
                ['name' => 'full_name', 'values' => ['Kajal Verma']],
                ['name' => 'phone_number', 'values' => ['+919876500011']],
                ['name' => 'city', 'values' => ['Satna']],
                ['name' => 'which_service', 'values' => ['Bridal makeup']],
            ]]),
        ]);
        $sync = app(MetaSyncService::class);
        $resolved = $sync->resolveInterests($c);
        $this->assertSame('600313', $resolved[0]['id']);
        $lead = $sync->fetchLead($this->business, $c, 'leadgen123');
        $this->assertNotNull($lead);
        $this->assertSame('Kajal Verma', $lead->name);
        $this->assertSame('meta_live', $lead->source);
        $this->assertSame(1, NotificationLog::count());
        // Dedupe on second fetch.
        $this->assertNull($sync->fetchLead($this->business, $c, 'leadgen123'));
        $this->assertSame(1, Lead::count());
    }

    public function test_whatsapp_template_send_status_webhook_and_staff_assign(): void
    {
        $setting = WhatsAppSetting::create(['business_id' => $this->business->id,
            'phone_number_id' => 'phone123', 'template_name' => 'new_lead_alert', 'status' => 'connected']);
        $setting->access_token = 'wa-token'; $setting->save();
        Http::fake(['graph.facebook.com/*/phone123/messages' => Http::response(['messages' => [['id' => 'wamid.123']]])]);
        $staff = User::create(['business_id' => $this->business->id, 'name' => 'Ritu',
            'email' => 'staff@test.in', 'phone' => '9876543211', 'role' => 'staff', 'password' => 'password']);
        $lead = Lead::create(['business_id' => $this->business->id, 'name' => 'Kajal', 'phone' => '9876500011',
            'city' => 'Satna', 'status' => 'new', 'source' => 'meta_live']);

        $log = app(WhatsAppService::class)->alertOwner($lead->load(['business', 'campaign']));
        $this->assertSame('sent', $log->status);
        $this->assertSame('wamid.123', $log->provider_message_id);
        Http::assertSent(fn ($req) => ($req['type'] ?? '') === 'template'
            && ($req['template']['name'] ?? '') === 'new_lead_alert');

        // Delivery + read status webhook updates the log.
        $this->postJson('/webhooks/whatsapp', ['entry' => [['changes' => [['value' => ['statuses' => [
            ['id' => 'wamid.123', 'status' => 'delivered'],
        ]]]]]]])->assertOk()->assertJson(['updated' => 1]);
        $this->assertSame('delivered', $log->fresh()->delivery_status);
        $this->assertNotNull($log->fresh()->delivered_at);

        // Assign to staff -> staff WhatsApp alert too.
        $this->actingAs($this->owner)->post("/leads/{$lead->id}/assign", ['assigned_to' => $staff->id])
            ->assertSessionHas('success');
        $this->assertSame($staff->id, $lead->fresh()->assigned_to);
        $this->assertSame(2, NotificationLog::count());
        $this->assertSame('919876543211', NotificationLog::latest('id')->first()->to_number);
    }

    public function test_whatsapp_fallback_simulated_without_keys(): void
    {
        config(['adleadflow.whatsapp.phone_number_id' => null, 'adleadflow.whatsapp.access_token' => null]);
        $lead = Lead::create(['business_id' => $this->business->id, 'name' => 'Asha', 'phone' => '9876500022', 'status' => 'new']);
        $log = app(WhatsAppService::class)->alertOwner($lead->load(['business', 'campaign']));
        $this->assertSame('simulated', $log->status);
        $this->assertStringStartsWith('https://wa.me/91', $log->wa_link);
    }

    public function test_wallet_auto_debit_idempotent_and_low_balance_pause(): void
    {
        $c = $this->campaign(['mode' => 'live']);
        CampaignMetric::create(['campaign_id' => $c->id, 'metric_date' => now()->subDay()->toDateString(),
            'spend' => 600, 'leads' => 10, 'impressions' => 1000, 'clicks' => 40]);
        CampaignMetric::create(['campaign_id' => $c->id, 'metric_date' => now()->toDateString(),
            'spend' => 1600, 'leads' => 20, 'impressions' => 2000, 'clicks' => 80]);
        $wallet = app(WalletService::class);
        $r = $wallet->debitDailySpend($this->business);
        $this->assertSame(2200.0, $r['debited']);
        $this->assertSame(300.0, $r['balance']); // 2500 - 2200, below 500 threshold
        $this->assertSame(1, $r['paused']);
        $this->assertSame('paused', $c->fresh()->status);
        $this->assertSame(2, WalletTransaction::where('type', 'debit')->count());
        // Idempotent second run.
        $r2 = $wallet->debitDailySpend($this->business->fresh());
        $this->assertSame(0.0, $r2['debited']);
        $this->assertSame(300.0, (float) $this->business->fresh()->wallet_balance);
        // Low-balance alert logged once.
        $this->assertSame(1, NotificationLog::where('message', 'like', '%Wallet balance kam%')->count());
    }

    public function test_wallet_shortfall_partial_debit(): void
    {
        $this->business->update(['wallet_balance' => 400]);
        $c = $this->campaign(['mode' => 'live']);
        CampaignMetric::create(['campaign_id' => $c->id, 'metric_date' => now()->toDateString(),
            'spend' => 900, 'leads' => 5, 'impressions' => 500, 'clicks' => 20]);
        $r = app(WalletService::class)->debitDailySpend($this->business->fresh());
        $this->assertSame(400.0, $r['debited']);
        $this->assertSame(500.0, $r['shortfall']);
        $this->assertSame(0.0, $r['balance']);
    }

    public function test_razorpay_order_verify_webhook_and_gst_invoice_idempotent(): void
    {
        config(['adleadflow.razorpay.key' => 'rzp_test_key', 'adleadflow.razorpay.secret' => 'rzp_secret',
                'adleadflow.razorpay.webhook_secret' => 'wh_secret']);
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_ABC123', 'status' => 'created'])]);
        $resp = $this->actingAs($this->owner)->postJson('/billing/order', ['purpose' => 'wallet', 'amount' => 1180]);
        $resp->assertOk()->assertJson(['mode' => 'live', 'order_id' => 'order_ABC123']);
        $paymentId = $resp->json('payment_id');

        $sig = hash_hmac('sha256', 'order_ABC123|pay_XYZ', 'rzp_secret');
        $this->actingAs($this->owner)->post('/billing/verify', [
            'payment_id' => $paymentId, 'razorpay_order_id' => 'order_ABC123',
            'razorpay_payment_id' => 'pay_XYZ', 'razorpay_signature' => $sig,
        ])->assertSessionHas('success');
        $payment = Payment::find($paymentId);
        $this->assertSame('paid', $payment->status);
        $this->assertSame(1000.0, (float) $payment->taxable_amount); // 1180 incl 18% GST
        $this->assertSame(180.0, (float) $payment->gst_amount);
        $this->assertNotNull($payment->invoice_number);
        $this->assertSame(3680.0, (float) $this->business->fresh()->wallet_balance);

        // Webhook replay does not double-credit.
        $body = json_encode(['event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_XYZ', 'order_id' => 'order_ABC123']]]]);
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wh_secret'),
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();
        $this->assertSame(3680.0, (float) $this->business->fresh()->wallet_balance);
        $this->assertSame(1, WalletTransaction::where('reference', 'recharge:' . $paymentId)->count());

        // Bad webhook signature rejected; invoice page renders for owner only.
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad', 'CONTENT_TYPE' => 'application/json',
        ], $body)->assertForbidden();
        $this->actingAs($this->owner)->get("/billing/invoice/{$paymentId}")->assertOk();
    }

    public function test_hindi_toggle_persists_and_tenant_isolation(): void
    {
        $this->actingAs($this->owner)->post('/language', ['locale' => 'hi'])->assertSessionHas('success');
        $this->assertSame('hi', $this->owner->fresh()->locale);
        $this->actingAs($this->owner)->get('/dashboard')->assertOk();

        $other = Business::create(['name' => 'Other', 'category' => 'shop', 'city' => 'Rewa',
            'whatsapp_number' => '9822011223', 'plan_slug' => 'pro', 'plan_expires_at' => now()->addMonth()]);
        $foreignLead = Lead::create(['business_id' => $other->id, 'name' => 'X', 'phone' => '9000000001', 'status' => 'new']);
        $foreignPayment = Payment::create(['business_id' => $other->id, 'purpose' => 'wallet', 'amount' => 500,
            'status' => 'paid', 'invoice_number' => 'ALF-2026-999999']);
        $this->actingAs($this->owner)->post("/leads/{$foreignLead->id}/assign", ['assigned_to' => $this->owner->id])->assertNotFound();
        $this->actingAs($this->owner)->get("/billing/invoice/{$foreignPayment->id}")->assertNotFound();
        // Staff cannot open WhatsApp settings / app review.
        $staff = User::create(['business_id' => $this->business->id, 'name' => 'Ritu',
            'email' => 'staff2@test.in', 'role' => 'staff', 'password' => 'password']);
        $this->actingAs($staff)->get('/whatsapp-settings')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/app-review')->assertForbidden();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin2@test.in', 'role' => 'superadmin', 'password' => 'password']);
        $this->actingAs($admin)->get('/admin/app-review')->assertOk();
        $this->actingAs($admin)->post('/admin/app-review', ['items' => ['business_verified' => true]])
            ->assertSessionHas('success');
    }

    public function test_commands_run_and_dedupe(): void
    {
        $this->connectLive();
        $this->conn->update(['token_expires_at' => now()->addDays(2)]);
        $c = $this->campaign(['mode' => 'live']);
        CampaignMetric::create(['campaign_id' => $c->id, 'metric_date' => now()->toDateString(),
            'spend' => 300, 'leads' => 5, 'impressions' => 500, 'clicks' => 20]);
        $this->artisan('adleadflow:wallet-debit')->assertExitCode(0);
        $this->artisan('adleadflow:wallet-debit')->assertExitCode(0);
        $this->assertSame(2200.0, (float) $this->business->fresh()->wallet_balance);
        $this->artisan('adleadflow:token-check')->assertExitCode(0);
        $this->artisan('adleadflow:token-check')->assertExitCode(0);
        $this->assertSame(1, NotificationLog::where('message', 'like', 'Facebook login expire%')->count());
        Http::fake(['graph.facebook.com/*' => Http::response(['data' => []])]);
        $this->artisan('adleadflow:sync')->assertExitCode(0);
    }
}
