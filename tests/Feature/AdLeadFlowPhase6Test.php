<?php
namespace Tests\Feature;
use App\Models\{AuditLog,Business,Plan,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdLeadFlowPhase6Test extends TestCase {
 use RefreshDatabase;
 public function test_appearance_themes_persist_for_owner_staff_superadmin(): void {
  Plan::create(['slug'=>'pro','name'=>'Pro','price_monthly'=>999,'max_active_campaigns'=>10,'max_leads_month'=>2000]);
  $b=Business::create(['name'=>'Glow','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876543210','plan_slug'=>'pro','plan_expires_at'=>now()->addMonth()]);
  foreach([['owner','o@test.in','royal-purple'],['staff','s@test.in','ocean-teal'],['superadmin','a@test.in','charcoal-gold']] as [$role,$email,$theme]){
   $u=User::create(['business_id'=>$role==='superadmin'?null:$b->id,'name'=>$role,'email'=>$email,'role'=>$role,'password'=>'password']);
   $this->actingAs($u)->get('/appearance')->assertOk();
   $this->actingAs($u)->post('/appearance',['theme'=>$theme])->assertRedirect();
   $this->assertSame($theme,$u->fresh()->theme);
  }
  $owner=User::where('email','o@test.in')->first();
  $this->actingAs($owner)->post('/appearance',['theme'=>'bad-theme'])->assertSessionHasErrors('theme');
  $this->assertGreaterThanOrEqual(3,AuditLog::where('action','appearance.changed')->count());
 }
 public function test_sitemap_robots_security_headers_and_landing(): void {
  $this->get('/')->assertOk();
  $this->get('/pricing')->assertOk();
  $this->get('/sitemap.xml')->assertOk()->assertSee('/pricing',false);
  $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:',false);
  $this->get('/')->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Frame-Options','SAMEORIGIN');
 }
 public function test_health_backup_remove_demo_dry_run_and_guard(): void {
  $this->seed();
  $this->artisan('adleadflow:health')->assertExitCode(0);
  $this->artisan('adleadflow:backup')->assertExitCode(0);
  $this->artisan('adleadflow:remove-demo')->assertExitCode(0);
  $this->assertDatabaseHas('businesses',['name'=>'Glow Studio Salon']);
  // Force without real superadmin must refuse.
  $this->artisan('adleadflow:remove-demo --force')->assertExitCode(1);
  $this->assertDatabaseHas('businesses',['name'=>'Glow Studio Salon']);
  User::create(['name'=>'Real Admin','email'=>'real@company.in','role'=>'superadmin','password'=>'password']);
  $this->artisan('adleadflow:remove-demo --force')->assertExitCode(0);
  $this->assertDatabaseMissing('businesses',['name'=>'Glow Studio Salon']);
  $this->assertDatabaseMissing('users',['email'=>'owner@adleadflow.test']);
  $this->assertDatabaseHas('users',['email'=>'real@company.in']);
 }
 public function test_audit_page_superadmin_only(): void {
  $admin=User::create(['name'=>'Admin','email'=>'admin@test.in','role'=>'superadmin','password'=>'password']);
  $owner=User::create(['name'=>'Owner','email'=>'owner@test.in','role'=>'owner','password'=>'password']);
  $this->actingAs($admin)->get('/admin/audit')->assertOk();
  $this->actingAs($owner)->get('/admin/audit')->assertForbidden();
 }
}
