<?php
namespace Tests\Feature;
use App\Models\{AutomationRule,Business,Campaign,Lead,NotificationLog,Plan,User,WeeklyReport};
use App\Services\{AutomationEngine,WhatsAppService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdLeadFlowPhase3Test extends TestCase {
 use RefreshDatabase; private Business $business; private User $owner;
 protected function setUp(): void { parent::setUp();
  Plan::create(['slug'=>'pro','name'=>'Pro','price_monthly'=>999,'max_active_campaigns'=>10,'max_leads_month'=>2000]);
  $this->business=Business::create(['name'=>'Glow','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876543210','plan_slug'=>'pro','plan_expires_at'=>now()->addMonth(),'wallet_balance'=>2500]);
  $this->owner=User::create(['business_id'=>$this->business->id,'name'=>'Priya','email'=>'o@test.in','phone'=>'9876543210','role'=>'owner','password'=>'password']);
 }
 private function campaign($over=[]){ return Campaign::create(array_merge(['business_id'=>$this->business->id,'name'=>'Ad','headline'=>'Offer','city'=>'Satna','radius_km'=>10,'age_min'=>18,'age_max'=>45,'gender'=>'all','daily_budget'=>300,'days'=>7,'total_budget'=>2100,'whatsapp_number'=>'9876543210','status'=>'active','mode'=>'simulator','spend'=>1000,'leads_count'=>10],$over)); }
 public function test_auto_apply_requires_owner_and_rule_switch_and_cooldown(): void {
  $weak=$this->campaign(['headline'=>'Weak','spend'=>2000,'leads_count'=>10]); // CPL200
  $rule=AutomationRule::create(['business_id'=>$this->business->id,'name'=>'Pause >120','type'=>'pause_high_cpl','threshold'=>120,'enabled'=>true,'auto_apply'=>true,'cooldown_hours'=>24]);
  $engine=app(AutomationEngine::class);
  $r=$engine->run($this->business); $this->assertSame(0,$r['auto_applied']); $this->assertSame('active',$weak->fresh()->status);
  $this->business->update(['auto_apply_enabled'=>true]);
  $r=$engine->run($this->business->fresh()); $this->assertSame(1,$r['auto_applied']); $this->assertSame('paused',$weak->fresh()->status);
  $weak->update(['status'=>'active']);
  $r=$engine->run($this->business->fresh()); $this->assertSame(0,$r['auto_applied']); // cooldown/dedupe
 }
 public function test_duplicate_lead_flagged_scored_and_alert_skipped(): void {
  $c=$this->campaign(['spend'=>400,'leads_count'=>10]);
  $a=Lead::create(['business_id'=>$this->business->id,'campaign_id'=>$c->id,'name'=>'Asha','phone'=>'+91 98765 00011','city'=>'Satna','answers'=>[['question'=>'Service?','answer'=>'Haircut'],['question'=>'When?','answer'=>'Today']],'status'=>'new']);
  $this->assertSame('9876500011',$a->phone); $this->assertGreaterThanOrEqual(75,$a->score); $this->assertSame('hot',$a->score_label); $this->assertFalse((bool)$a->is_duplicate);
  $b=Lead::create(['business_id'=>$this->business->id,'campaign_id'=>$c->id,'name'=>'Asha','phone'=>'9876500011','city'=>'Satna','answers'=>[],'status'=>'new']);
  $this->assertTrue((bool)$b->is_duplicate); $this->assertSame($a->id,$b->duplicate_of_id);
  $log=app(WhatsAppService::class)->alertOwner($b->load(['business','campaign']));
  $this->assertSame('duplicate_skipped',$log->status);
 }
 public function test_followup_reminders_and_weekly_report_dedupe(): void {
  $lead=Lead::create(['business_id'=>$this->business->id,'name'=>'Kajal','phone'=>'9876500022','city'=>'Satna','answers'=>[['question'=>'S?','answer'=>'Facial']],'status'=>'new','followup_due_at'=>now()->subHour()]);
  $engine=app(AutomationEngine::class);
  $this->assertSame(1,$engine->followupReminders($this->business));
  $this->assertSame(0,$engine->followupReminders($this->business));
  $report=$engine->weeklyReport($this->business);
  $this->assertNotNull($report->sent_at); $this->assertSame(1,WeeklyReport::count());
  $engine->weeklyReport($this->business);
  $this->assertSame(1,WeeklyReport::count());
  $this->assertGreaterThanOrEqual(2,NotificationLog::where('business_id',$this->business->id)->count());
 }
 public function test_multilingual_switcher_persists_and_english_default(): void {
  $this->assertSame('en',$this->owner->fresh()->locale ?? 'en');
  foreach(['hi','mr','ta','te','kn','en'] as $locale){
   $this->actingAs($this->owner)->post('/language',['locale'=>$locale])->assertRedirect();
   $this->assertSame($locale,$this->owner->fresh()->locale);
  }
  $this->actingAs($this->owner)->post('/language',['locale'=>'xx'])->assertSessionHasErrors('locale');
 }
 public function test_automation_settings_owner_only_and_command_dedupe(): void {
  $staff=User::create(['business_id'=>$this->business->id,'name'=>'Staff','email'=>'s@test.in','role'=>'staff','password'=>'password']);
  $this->actingAs($staff)->post('/automation/settings',['auto_apply_enabled'=>true])->assertForbidden();
  $this->actingAs($this->owner)->post('/automation/settings',['auto_apply_enabled'=>true,'weekly_report_enabled'=>true,'followup_reminders_enabled'=>true,'followup_after_hours'=>2])->assertRedirect();
  $this->assertTrue((bool)$this->business->fresh()->auto_apply_enabled);
  $this->artisan('adleadflow:automations --weekly')->assertExitCode(0);
  $this->artisan('adleadflow:automations --weekly')->assertExitCode(0);
  $this->assertSame(1,WeeklyReport::count());
 }
}
