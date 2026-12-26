<?php
namespace Tests\Feature;
use App\Models\{AbTest,AdTemplate,Business,Campaign,Plan,User};
use App\Services\AbTestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdLeadFlowPhase4Test extends TestCase {
 use RefreshDatabase; private Business $business; private User $owner;
 protected function setUp(): void { parent::setUp();
  Plan::create(['slug'=>'pro','name'=>'Pro','price_monthly'=>999,'max_active_campaigns'=>10,'max_leads_month'=>2000]);
  $this->business=Business::create(['name'=>'Glow','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876543210','plan_slug'=>'pro','plan_expires_at'=>now()->addMonth(),'wallet_balance'=>2500]);
  $this->owner=User::create(['business_id'=>$this->business->id,'name'=>'Priya','email'=>'o@test.in','role'=>'owner','password'=>'password']);
 }
 private function campaign($over=[]){ return Campaign::create(array_merge(['business_id'=>$this->business->id,'name'=>'Ad','headline'=>'Offer','city'=>'Satna','radius_km'=>10,'age_min'=>18,'age_max'=>45,'gender'=>'all','daily_budget'=>300,'days'=>7,'total_budget'=>2100,'whatsapp_number'=>'9876543210','status'=>'active','mode'=>'simulator','spend'=>1000,'leads_count'=>20],$over)); }
 public function test_templates_seeded_and_wizard_prefill_and_own_template_isolation(): void {
  $this->seed();
  $this->assertGreaterThanOrEqual(24,AdTemplate::where('is_system',true)->count());
  $tpl=AdTemplate::where('category','salon')->first();
  $this->actingAs($this->owner)->get('/templates?category=salon')->assertOk();
  $this->actingAs($this->owner)->get('/campaigns/new?template='.$tpl->id)->assertOk()->assertInertia(fn($page)=>$page->where('template.headline',$tpl->headline));
  $this->actingAs($this->owner)->post('/templates',['name'=>'My Offer','headline'=>'My Headline','category'=>'salon'])->assertRedirect();
  $this->assertDatabaseHas('ad_templates',['business_id'=>$this->business->id,'name'=>'My Offer']);
 }
 public function test_ab_variant_creation_and_winner_pause_loser(): void {
  $a=$this->campaign(['headline'=>'A headline','spend'=>1000,'leads_count'=>20]); //50
  $this->actingAs($this->owner)->post('/ab-tests',['name'=>'Headline test','campaign_a_id'=>$a->id,'mode'=>'variant','variant_headline'=>'B headline','min_leads'=>20,'pause_loser'=>true])->assertRedirect();
  $test=AbTest::first(); $this->assertNotNull($test); $b=$test->campaignB;
  $this->assertSame('B headline',$b->headline); $this->assertSame('B',$b->variant_label);
  $b->update(['spend'=>2000,'leads_count'=>20]); //100 loser
  $result=app(AbTestService::class)->evaluate($test->fresh());
  $this->assertSame('completed',$result->status); $this->assertSame($a->id,$result->winner_campaign_id);
  $this->assertSame('paused',$b->fresh()->status);
 }
 public function test_ab_waits_for_min_leads_and_existing_mode_validation(): void {
  $a=$this->campaign(['spend'=>500,'leads_count'=>5]); $b=$this->campaign(['headline'=>'B','spend'=>500,'leads_count'=>5]);
  $test=AbTest::create(['business_id'=>$this->business->id,'name'=>'Wait','campaign_a_id'=>$a->id,'campaign_b_id'=>$b->id,'min_leads'=>20,'started_at'=>now()]);
  $result=app(AbTestService::class)->evaluate($test);
  $this->assertSame('running',$result->status); $this->assertStringContainsString('Waiting',$result->decision_note);
  $this->actingAs($this->owner)->post('/ab-tests',['name'=>'Bad','campaign_a_id'=>$a->id,'mode'=>'existing','campaign_b_id'=>$a->id])->assertStatus(422);
  $this->artisan('adleadflow:ab-tests')->assertExitCode(0);
 }
}
