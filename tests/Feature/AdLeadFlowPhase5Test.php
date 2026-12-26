<?php
namespace Tests\Feature;
use App\Models\{Business,Payment,Plan,Reseller,ResellerEarning,ResellerPayout,User};
use App\Services\ResellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdLeadFlowPhase5Test extends TestCase {
 use RefreshDatabase; private Business $business; private User $admin; private Reseller $reseller; private User $resellerUser;
 protected function setUp(): void { parent::setUp();
  Plan::create(['slug'=>'pro','name'=>'Pro','price_monthly'=>999,'max_active_campaigns'=>10,'max_leads_month'=>2000]);
  $this->reseller=Reseller::create(['name'=>'Agency','email'=>'agency@test.in','code'=>'AGENCY20','commission_percent'=>20,'status'=>'active']);
  $this->business=Business::create(['name'=>'Glow','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876543210','plan_slug'=>'pro','plan_expires_at'=>now()->addMonth(),'wallet_balance'=>0,'reseller_id'=>$this->reseller->id]);
  $this->admin=User::create(['name'=>'Admin','email'=>'admin@test.in','role'=>'superadmin','password'=>'password']);
  $this->resellerUser=User::create(['reseller_id'=>$this->reseller->id,'name'=>'Agency','email'=>'agency@test.in','role'=>'reseller','password'=>'password']);
 }
 public function test_commission_accrues_once_on_paid_payment_and_payout(): void {
  $pay=Payment::create(['business_id'=>$this->business->id,'purpose'=>'plan','plan_slug'=>'pro','amount'=>999,'gateway'=>'test','status'=>'pending']);
  $this->assertSame(0,ResellerEarning::count());
  $pay->update(['status'=>'paid']); $pay->update(['status'=>'paid']);
  $this->assertSame(1,ResellerEarning::count());
  $this->assertEquals(199.80,(float)ResellerEarning::first()->commission_amount);
  $this->actingAs($this->admin)->post('/admin/resellers/payout',['reseller_id'=>$this->reseller->id,'amount'=>199.80,'method'=>'bank','reference'=>'UTR1'])->assertRedirect();
  $this->assertSame('paid',ResellerEarning::first()->fresh()->status);
  $this->assertEquals(0.0,$this->reseller->fresh()->pendingBalance());
 }

 public function test_wallet_recharge_earns_no_commission(): void {
  $wallet=Payment::create(['business_id'=>$this->business->id,'purpose'=>'wallet','amount'=>2500,'gateway'=>'test','status'=>'paid']);
  $wallet->update(['status'=>'paid']);
  $this->assertSame(0,ResellerEarning::count());
  $this->assertNull(app(ResellerService::class)->accrue($wallet));
  $this->assertSame(0,app(ResellerService::class)->accrueAll());
  $this->assertEquals(0.0,$this->reseller->fresh()->pendingBalance());
 }
 public function test_reconcile_removes_unpaid_wallet_commission_but_keeps_paid_history(): void {
  $plan=Payment::create(['business_id'=>$this->business->id,'purpose'=>'plan','plan_slug'=>'pro','amount'=>999,'gateway'=>'test','status'=>'paid']);
  $wallet=Payment::create(['business_id'=>$this->business->id,'purpose'=>'wallet','amount'=>2500,'gateway'=>'test','status'=>'paid']);
  $paidWallet=Payment::create(['business_id'=>$this->business->id,'purpose'=>'wallet','amount'=>1000,'gateway'=>'test','status'=>'paid']);
  // Simulate rows accrued under the old every-payment rule.
  ResellerEarning::create(['reseller_id'=>$this->reseller->id,'business_id'=>$this->business->id,'payment_id'=>$wallet->id,'base_amount'=>2500,'commission_percent'=>20,'commission_amount'=>500,'status'=>'pending']);
  ResellerEarning::create(['reseller_id'=>$this->reseller->id,'business_id'=>$this->business->id,'payment_id'=>$paidWallet->id,'base_amount'=>1000,'commission_percent'=>20,'commission_amount'=>200,'status'=>'paid','paid_at'=>now()]);
  $this->assertEquals(699.80,$this->reseller->fresh()->pendingBalance());
  $this->assertSame(1,app(ResellerService::class)->reconcileUnpaidNonPlanCommissions());
  $this->assertSame(0,app(ResellerService::class)->reconcileUnpaidNonPlanCommissions());
  $this->assertEquals(199.80,$this->reseller->fresh()->pendingBalance());
  $this->assertDatabaseMissing('reseller_earnings',['payment_id'=>$wallet->id]);
  $this->assertDatabaseHas('reseller_earnings',['payment_id'=>$paidWallet->id,'status'=>'paid','commission_amount'=>200]);
  $this->assertDatabaseHas('reseller_earnings',['payment_id'=>$plan->id,'status'=>'pending','commission_amount'=>199.80]);
 }
 public function test_demo_seed_pending_commission_is_plan_only(): void {
  $this->seed(); $this->seed();
  $demo=Reseller::where('code','SATNA20')->firstOrFail();
  $this->assertEquals(199.80,$demo->pendingBalance());
  $earnings=ResellerEarning::where('reseller_id',$demo->id)->with('payment')->get();
  $this->assertCount(1,$earnings);
  $this->assertSame('plan',$earnings->first()->payment->purpose);
  $this->assertEquals(999.0,(float)$earnings->first()->base_amount);
  $this->assertEquals(199.80,(float)$earnings->first()->commission_amount);
  $this->assertSame(0,ResellerPayout::where('reseller_id',$demo->id)->where('reference','DEMO-UTR-001')->count());
 }
 public function test_reseller_creates_client_and_isolation(): void {
  $other=Business::create(['name'=>'Other','category'=>'shop','city'=>'Rewa','whatsapp_number'=>'9822011111','plan_slug'=>'trial','trial_ends_at'=>now()->addDays(5)]);
  $this->actingAs($this->resellerUser)->get('/reseller')->assertOk();
  $this->actingAs($this->resellerUser)->post('/reseller/clients',['owner_name'=>'New Owner','owner_email'=>'new@test.in','business_name'=>'New Salon','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876500099'])->assertRedirect();
  $this->assertDatabaseHas('businesses',['name'=>'New Salon','reseller_id'=>$this->reseller->id]);
  $this->actingAs($this->resellerUser)->post('/reseller/act-as/'.$other->id)->assertNotFound();
  $client=Business::where('name','New Salon')->first();
  $this->actingAs($this->resellerUser)->post('/reseller/act-as/'.$client->id)->assertRedirect('/dashboard');
  $this->actingAs($this->resellerUser)->get('/dashboard')->assertOk();
  $this->actingAs($this->resellerUser)->get('/billing')->assertForbidden();
 }
 public function test_referral_registration_and_superadmin_create_reseller(): void {
  $this->post('/register',['name'=>'Ref Owner','email'=>'ref@test.in','password'=>'password','password_confirmation'=>'password','business_name'=>'Ref Salon','category'=>'salon','city'=>'Satna','whatsapp_number'=>'9876500088','ref'=>'AGENCY20'])->assertRedirect('/dashboard');
  $this->assertDatabaseHas('businesses',['name'=>'Ref Salon','reseller_id'=>$this->reseller->id]);
  $this->actingAs($this->admin)->post('/admin/resellers',['name'=>'New Agency','email'=>'newagency@test.in','commission_percent'=>15])->assertRedirect();
  $this->assertDatabaseHas('users',['email'=>'newagency@test.in','role'=>'reseller']);
  $this->seed(); $this->seed();
  $this->assertSame(1,Reseller::where('code','SATNA20')->count());
 }
}
