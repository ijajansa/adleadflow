<?php
namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Models\AutomationSuggestion;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\MetaConnection;
use App\Models\NotificationLog;
use App\Models\Plan;
use App\Models\User;
use App\Services\BudgetEstimator;
use App\Services\InsightService;
use App\Services\MetaAdsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdLeadFlowPhase1Test extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private User $owner;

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
        ]);
        $this->owner = User::create([
            'business_id' => $this->business->id, 'name' => 'Priya', 'email' => 'owner@test.in',
            'role' => 'owner', 'password' => 'password',
        ]);
        MetaConnection::create(['business_id' => $this->business->id, 'status' => 'simulator']);
    }

    private function campaign(array $over = []): Campaign
    {
        return Campaign::create(array_merge([
            'business_id' => $this->business->id, 'name' => 'Test Ad', 'headline' => 'Haircut ₹199',
            'city' => 'Satna', 'radius_km' => 10, 'age_min' => 18, 'age_max' => 45, 'gender' => 'all',
            'daily_budget' => 300, 'days' => 7, 'total_budget' => 2100,
            'whatsapp_number' => '9876543210', 'questions' => ['Which service?'],
            'status' => 'active', 'mode' => 'simulator',
        ], $over));
    }

    private function validAd(array $over = []): array
    {
        return array_merge([
            'name' => 'Diwali Offer', 'headline' => 'Haircut + Spa only ₹499', 'offer_text' => 'Limited period',
            'city' => 'Satna', 'pincode' => '485001', 'radius_km' => 10, 'age_min' => 18, 'age_max' => 45,
            'gender' => 'all', 'interests' => ['Beauty parlour'], 'daily_budget' => 300, 'days' => 7,
            'whatsapp_number' => '9876543210', 'questions' => ['Which service do you want?'],
        ], $over);
    }

    public function test_budget_estimator_math(): void
    {
        $e = BudgetEstimator::estimate('salon', 300, 7); // total 2100, CPL 40–90
        $this->assertSame(2100.0, $e['total_budget']);
        $this->assertSame(23, $e['est_leads_min']); // floor(2100/90)
        $this->assertSame(53, $e['est_leads_max']); // ceil(2100/40)
    }

    public function test_owner_can_create_campaign_in_simulator_mode(): void
    {
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd())->assertRedirect('/campaigns');
        $c = Campaign::first();
        $this->assertSame('simulator', $c->mode);
        $this->assertStringStartsWith('sim_camp_', $c->meta_campaign_id);
        $this->assertSame(2100.0, (float) $c->total_budget);
        $this->assertSame(23, $c->est_leads_min);
    }

    public function test_campaign_validation_rejects_low_budget_and_bad_whatsapp(): void
    {
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd(['daily_budget' => 50]))
            ->assertSessionHasErrors('daily_budget');
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd(['whatsapp_number' => '12345']))
            ->assertSessionHasErrors('whatsapp_number');
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd(['age_min' => 40, 'age_max' => 20]))
            ->assertSessionHasErrors('age_max');
        $this->assertSame(0, Campaign::count());
    }

    public function test_plan_limit_blocks_extra_active_campaigns(): void
    {
        $this->business->update(['plan_slug' => 'trial', 'trial_ends_at' => now()->addDays(5), 'plan_expires_at' => null]);
        $this->campaign();
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd())->assertSessionHas('error');
        $this->assertSame(1, Campaign::count());
    }

    public function test_expired_plan_blocks_campaign_creation(): void
    {
        $this->business->update(['plan_expires_at' => now()->subDay()]);
        $this->actingAs($this->owner)->post('/campaigns', $this->validAd())->assertSessionHas('error');
        $this->assertSame(0, Campaign::count());
    }

    public function test_tenant_isolation_between_businesses(): void
    {
        $other = Business::create(['name' => 'Other', 'category' => 'shop', 'city' => 'Rewa',
            'whatsapp_number' => '9822011223', 'plan_slug' => 'pro', 'plan_expires_at' => now()->addMonth()]);
        $foreign = $this->campaign(['business_id' => $other->id]);
        $foreignLead = Lead::create(['business_id' => $other->id, 'campaign_id' => $foreign->id,
            'name' => 'X', 'phone' => '9000000001', 'status' => 'new']);
        $this->actingAs($this->owner)->post("/campaigns/{$foreign->id}/toggle")->assertNotFound();
        $this->actingAs($this->owner)->post("/leads/{$foreignLead->id}/status", ['status' => 'converted'])->assertNotFound();
        $this->actingAs($this->owner)->get('/leads')->assertOk()->assertDontSee('Other');
    }

    public function test_staff_cannot_access_billing_or_meta(): void
    {
        $staff = User::create(['business_id' => $this->business->id, 'name' => 'Ritu',
            'email' => 'staff@test.in', 'role' => 'staff', 'password' => 'password']);
        $this->actingAs($staff)->get('/billing')->assertForbidden();
        $this->actingAs($staff)->get('/meta-connect')->assertForbidden();
        $this->actingAs($staff)->get('/leads')->assertOk();
        $this->actingAs($staff)->get('/dashboard')->assertOk();
    }

    public function test_superadmin_parity_act_as_business(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.in', 'role' => 'superadmin', 'password' => 'password']);
        $this->campaign();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->post("/admin/act-as/{$this->business->id}")->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/campaigns')->assertOk();
        $this->actingAs($this->owner)->get('/admin')->assertForbidden();
    }

    public function test_simulator_day_reconciles_metrics_leads_and_whatsapp_log(): void
    {
        $c = $this->campaign();
        $this->actingAs($this->owner)->post("/campaigns/{$c->id}/simulate")->assertRedirect();
        $c->refresh();
        $this->assertGreaterThan(0, $c->leads_count);
        $this->assertSame($c->leads_count, $c->leads()->count());
        $this->assertSame($c->leads_count, (int) $c->metrics()->sum('leads'));
        $this->assertSame((float) $c->spend, (float) $c->metrics()->sum('spend'));
        $this->assertSame($c->leads_count, NotificationLog::where('business_id', $this->business->id)->count());
        $log = NotificationLog::first();
        $this->assertSame('simulated', $log->status);
        $this->assertStringStartsWith('https://wa.me/91', $log->wa_link);
    }

    public function test_meta_lead_webhook_creates_lead_and_alerts_once(): void
    {
        $c = $this->campaign(['meta_ad_id' => '120123', 'meta_campaign_id' => '120999']);
        $payload = ['entry' => [['changes' => [['field' => 'leadgen', 'value' => [
            'leadgen_id' => 'lead_abc_1', 'ad_id' => '120123', 'campaign_id' => '120999',
            'field_data' => [
                ['name' => 'full_name', 'values' => ['Kavita Singh']],
                ['name' => 'phone_number', 'values' => ['+91 98111 22233']],
                ['name' => 'city', 'values' => ['Satna']],
                ['name' => 'which_service', 'values' => ['Bridal makeup']],
            ],
        ]]]]]];
        $this->postJson('/webhooks/meta-leads', $payload)->assertOk()->assertJson(['created' => 1]);
        $lead = Lead::first();
        $this->assertSame('Kavita Singh', $lead->name);
        $this->assertSame('meta_webhook', $lead->source);
        $this->assertSame(1, $c->fresh()->leads_count);
        $this->assertSame(1, NotificationLog::count());
        // Duplicate delivery must not create a second lead.
        $this->postJson('/webhooks/meta-leads', $payload)->assertOk()->assertJson(['created' => 0]);
        $this->assertSame(1, Lead::count());
    }

    public function test_meta_webhook_verification_handshake(): void
    {
        $this->get('/webhooks/meta-leads?hub_mode=subscribe&hub_verify_token=' . config('adleadflow.meta.webhook_verify_token') . '&hub_challenge=xyz123')
            ->assertOk()->assertSee('xyz123');
        $this->get('/webhooks/meta-leads?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=xyz')
            ->assertForbidden();
    }

    public function test_insight_best_and_weakest_logic(): void
    {
        $best = $this->campaign(['name' => 'Best', 'headline' => 'Nail Art ₹299', 'spend' => 1120, 'leads_count' => 28]); // CPL 40
        $mid = $this->campaign(['name' => 'Mid', 'headline' => 'Bridal ₹4999', 'spend' => 4200, 'leads_count' => 84]); // CPL 50
        $weak = $this->campaign(['name' => 'Weak', 'headline' => 'Facial Glow', 'spend' => 3500, 'leads_count' => 25, 'radius_km' => 10]); // CPL 140
        $summary = app(InsightService::class)->summary($this->business);
        $this->assertSame($best->id, $summary['best']->id);
        $this->assertSame($weak->id, $summary['weakest']->id);
        $this->assertSame(8820.0, $summary['total_spend']);
        $this->assertSame(137, $summary['total_leads']);

        app(InsightService::class)->runChecks($this->business);
        $types = AutomationSuggestion::pluck('type')->all();
        $this->assertContains('scale_winner', $types);
        $this->assertContains('pause_weak', $types);
        $this->assertContains('change_creative', $types);
        // Deduped on re-run.
        $count = AutomationSuggestion::count();
        app(InsightService::class)->runChecks($this->business);
        $this->assertSame($count, AutomationSuggestion::count());
    }

    public function test_suggestion_approve_applies_pause_and_scale(): void
    {
        $weak = $this->campaign(['spend' => 3500, 'leads_count' => 25]);
        $s = AutomationSuggestion::create(['business_id' => $this->business->id, 'campaign_id' => $weak->id,
            'type' => 'pause_weak', 'title' => 'Pause', 'message' => 'x', 'action' => ['kind' => 'pause'], 'status' => 'pending']);
        $this->actingAs($this->owner)->post("/automation/suggestions/{$s->id}/decide", ['decision' => 'approve']);
        $this->assertSame('paused', $weak->fresh()->status);
        $this->assertSame('applied', $s->fresh()->status);

        $best = $this->campaign(['daily_budget' => 300, 'days' => 7]);
        $s2 = AutomationSuggestion::create(['business_id' => $this->business->id, 'campaign_id' => $best->id,
            'type' => 'scale_winner', 'title' => 'Scale', 'message' => 'x',
            'action' => ['kind' => 'scale_budget', 'percent' => 20], 'status' => 'pending']);
        $this->actingAs($this->owner)->post("/automation/suggestions/{$s2->id}/decide", ['decision' => 'approve']);
        $this->assertSame(360.0, (float) $best->fresh()->daily_budget);
    }

    public function test_automation_rules_create_suggestions(): void
    {
        $this->campaign(['spend' => 3500, 'leads_count' => 25]); // CPL 140
        AutomationRule::create(['business_id' => $this->business->id, 'name' => 'Pause over 120',
            'type' => 'pause_high_cpl', 'threshold' => 120, 'action_value' => 20, 'enabled' => true]);
        app(InsightService::class)->runChecks($this->business);
        $this->assertTrue(AutomationSuggestion::where('type', 'like', 'rule_pause_%')->exists());
        // Nothing auto-paused without approval.
        $this->assertSame('active', Campaign::first()->status);
    }

    public function test_meta_payload_builders(): void
    {
        $c = $this->campaign(['gender' => 'female', 'interests' => ['Bridal makeup']]);
        $svc = app(MetaAdsService::class);
        $camp = $svc->campaignPayload($c);
        $this->assertSame('OUTCOME_LEADS', $camp['objective']);
        $adset = $svc->adSetPayload($c, '123');
        $this->assertSame(30000, $adset['daily_budget']); // ₹300 in paise
        $this->assertSame([2], $adset['targeting']['genders']);
        $this->assertSame('LEAD_GENERATION', $adset['optimization_goal']);
        $form = $svc->leadFormPayload($c);
        $this->assertSame('FULL_NAME', $form['questions'][0]['type']);
        $this->assertStringStartsWith('https://wa.me/919876543210', $form['follow_up_action_url']);
    }

    public function test_meta_token_stored_encrypted(): void
    {
        $this->actingAs($this->owner)->post('/meta-connect', [
            'mode' => 'own', 'page_id' => '111', 'page_name' => 'Glow', 'ad_account_id' => 'act_999',
            'access_token' => 'EAABsecretToken123', 'use_simulator' => false,
        ])->assertRedirect();
        $raw = \DB::table('meta_connections')->where('business_id', $this->business->id)->value('access_token');
        $this->assertStringNotContainsString('EAABsecretToken123', $raw);
        $this->assertSame('EAABsecretToken123', MetaConnection::first()->access_token);
        $this->assertSame('connected', MetaConnection::first()->status);
    }

    public function test_registration_creates_business_trial_and_owner(): void
    {
        $this->post('/register', [
            'name' => 'Amit', 'email' => 'amit@test.in', 'password' => 'secret1', 'password_confirmation' => 'secret1',
            'business_name' => 'Success Coaching', 'category' => 'coaching', 'city' => 'Rewa',
            'whatsapp_number' => '9822011223',
        ])->assertRedirect('/dashboard');
        $b = Business::where('name', 'Success Coaching')->first();
        $this->assertSame('trial', $b->plan_slug);
        $this->assertTrue($b->planActive());
        $this->assertSame('not_connected', $b->metaConnection->status);
    }

    public function test_test_mode_plan_and_wallet_payment(): void
    {
        $this->actingAs($this->owner)->post('/billing/pay', ['purpose' => 'wallet', 'amount' => 1000]);
        $this->assertSame(3500.0, (float) $this->business->fresh()->wallet_balance);
        $this->actingAs($this->owner)->post('/billing/pay', ['purpose' => 'plan', 'plan_slug' => 'basic']);
        $this->assertSame('basic', $this->business->fresh()->plan_slug);
        $this->assertDatabaseHas('payments', ['purpose' => 'plan', 'gateway' => 'test', 'status' => 'paid']);
    }

    public function test_lead_status_flow_and_alert_polling(): void
    {
        $c = $this->campaign();
        $lead = Lead::create(['business_id' => $this->business->id, 'campaign_id' => $c->id,
            'name' => 'Neha', 'phone' => '9811122233', 'city' => 'Satna', 'status' => 'new', 'source' => 'simulator']);
        $this->actingAs($this->owner)->getJson('/lead-alerts?after=0')
            ->assertOk()->assertJsonPath('latest_id', $lead->id)->assertJsonPath('new_count', 1);
        $this->actingAs($this->owner)->post("/leads/{$lead->id}/status", ['status' => 'converted']);
        $this->assertSame('converted', $lead->fresh()->status);
        $this->assertStringStartsWith('https://wa.me/919811122233', $lead->waLink());
    }

    public function test_seeder_is_idempotent_and_reconciles(): void
    {
        $this->seed();
        $leadsAfterFirst = Lead::count();
        $this->seed();
        $this->assertSame($leadsAfterFirst, Lead::count());
        $salon = Business::where('name', 'Glow Studio Salon')->first();
        $this->assertSame(11620.0, (float) $salon->campaigns()->sum('spend'));
        $this->assertSame(177, (int) $salon->campaigns()->sum('leads_count'));
        $this->assertSame(177, $salon->leads()->count());
        foreach ($salon->campaigns as $c) {
            $this->assertSame((float) $c->spend, (float) $c->metrics()->sum('spend'), $c->name);
            $this->assertSame($c->leads_count, (int) $c->metrics()->sum('leads'), $c->name);
        }
    }

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk();
        $this->get('/pricing')->assertOk();
        $this->get('/privacy')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }
}
