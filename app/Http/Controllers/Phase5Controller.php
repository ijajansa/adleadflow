<?php
namespace App\Http\Controllers;
use App\Models\Business;
use App\Models\MetaConnection;
use App\Models\Reseller;
use App\Models\ResellerEarning;
use App\Models\ResellerPayout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
class Phase5Controller extends Controller {
 private function resellerFor(Request $request): ?Reseller {
  $u=$request->user();
  if($u->role==='reseller') return Reseller::findOrFail($u->reseller_id);
  if($u->isSuperadmin()) return Reseller::orderBy('id')->first();
  abort(403);
 }
 public function index(Request $request){
  $u=$request->user(); $isAdmin=$u->isSuperadmin();
  $resellers=$isAdmin?Reseller::withCount('businesses')->latest()->get():Reseller::whereKey($u->reseller_id)->withCount('businesses')->get();
  $selectedId=$request->query('reseller_id');
  $selected=$isAdmin?($selectedId?Reseller::find($selectedId):$resellers->first()):$resellers->first();
  $businesses=$selected?Business::where('reseller_id',$selected->id)->withCount(['campaigns','leads'])->latest()->paginate(10)->withQueryString():null;
  $earnings=$selected?ResellerEarning::where('reseller_id',$selected->id)->with(['business','payment'])->latest()->paginate(10,['*'],'earnings_page')->withQueryString():null;
  $payouts=$selected?ResellerPayout::where('reseller_id',$selected->id)->latest()->limit(10)->get():collect();
  return Inertia::render('panel/reseller',[
   'is_admin'=>$isAdmin,
   'resellers'=>$resellers->map(fn($r)=>['id'=>$r->id,'name'=>$r->name,'email'=>$r->email,'phone'=>$r->phone,'code'=>$r->code,'commission_percent'=>(float)$r->commission_percent,'status'=>$r->status,'businesses_count'=>$r->businesses_count,'pending'=>(float)$r->pendingBalance(),'earned'=>(float)$r->earnings()->sum('commission_amount'),'paid'=>(float)$r->payouts()->sum('amount')]),
   'selected'=>$selected?['id'=>$selected->id,'name'=>$selected->name,'code'=>$selected->code,'commission_percent'=>(float)$selected->commission_percent,'pending'=>(float)$selected->pendingBalance(),'referral_link'=>url('/register?ref='.$selected->code)]:null,
   'businesses'=>$businesses ? $businesses->through(fn($b)=>['id'=>$b->id,'name'=>$b->name,'category'=>$b->categoryLabel(),'city'=>$b->city,'plan_slug'=>$b->plan_slug,'wallet_balance'=>(float)$b->wallet_balance,'campaigns_count'=>$b->campaigns_count,'leads_count'=>$b->leads_count,'commission_percent'=>$b->commission_percent!==null?(float)$b->commission_percent:null,'owner'=>$b->owner?->email]):null,
   'earnings'=>$earnings ? $earnings->through(fn($e)=>['id'=>$e->id,'business'=>$e->business?->name,'purpose'=>$e->payment?->purpose,'plan_slug'=>$e->payment?->plan_slug,'base_amount'=>(float)$e->base_amount,'commission_percent'=>(float)$e->commission_percent,'commission_amount'=>(float)$e->commission_amount,'status'=>$e->status,'created_at'=>$e->created_at->format('d M Y')]):null,
   'payouts'=>$payouts->map(fn($p)=>['id'=>$p->id,'amount'=>(float)$p->amount,'method'=>$p->method,'reference'=>$p->reference,'status'=>$p->status,'paid_at'=>$p->paid_at?->format('d M Y')]),
   'all_businesses'=>$isAdmin?Business::latest()->get(['id','name','city','reseller_id']):[],
   'categories'=>collect(config('adleadflow.categories'))->map(fn($c,$k)=>['value'=>$k,'label'=>$c['label']])->values(),
  ]);
 }
 public function storeReseller(Request $request){
  abort_unless($request->user()->isSuperadmin(),403);
  $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|unique:users,email|unique:resellers,email','phone'=>'nullable|string|max:20','commission_percent'=>'nullable|numeric|min:0|max:80','password'=>'nullable|string|min:6']);
  $code='REF'.strtoupper(Str::random(6));
  $reseller=Reseller::create(['name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone']??null,'code'=>$code,'commission_percent'=>$data['commission_percent']??20,'status'=>'active']);
  User::create(['reseller_id'=>$reseller->id,'name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone']??null,'role'=>'reseller','password'=>Hash::make($data['password']??'password')]);
  return back()->with('success','Reseller created. Referral code: '.$code);
 }
 public function assignBusiness(Request $request){
  abort_unless($request->user()->isSuperadmin(),403);
  $data=$request->validate(['business_id'=>'required|exists:businesses,id','reseller_id'=>'nullable|exists:resellers,id','commission_percent'=>'nullable|numeric|min:0|max:80']);
  Business::findOrFail($data['business_id'])->update(['reseller_id'=>$data['reseller_id']??null,'commission_percent'=>$data['commission_percent']??null]);
  app(\App\Services\ResellerService::class)->accrueAll();
  return back()->with('success','Business assignment updated and commission checked.');
 }
 public function createClient(Request $request){
  $reseller=$this->resellerFor($request); abort_if(!$reseller,404,'Create a reseller first.');
  $data=$request->validate(['owner_name'=>'required|string|max:100','owner_email'=>'required|email|unique:users,email','business_name'=>'required|string|max:120','category'=>['required',Rule::in(array_keys(config('adleadflow.categories')))],'city'=>'required|string|max:80','whatsapp_number'=>'required|string|regex:/^[6-9]\d{9}$/','password'=>'nullable|string|min:6']);
  $business=Business::create(['name'=>$data['business_name'],'category'=>$data['category'],'city'=>$data['city'],'whatsapp_number'=>$data['whatsapp_number'],'plan_slug'=>'trial','trial_ends_at'=>now()->addDays(14),'wallet_balance'=>0,'status'=>'active','reseller_id'=>$reseller->id]);
  User::create(['business_id'=>$business->id,'name'=>$data['owner_name'],'email'=>$data['owner_email'],'phone'=>$data['whatsapp_number'],'role'=>'owner','password'=>Hash::make($data['password']??'password')]);
  MetaConnection::create(['business_id'=>$business->id,'mode'=>'own','status'=>'not_connected']);
  $request->session()->put('acting_business_id',$business->id);
  return back()->with('success','Client business created under your reseller account.');
 }
 public function actAs(Request $request, Business $business){
  $u=$request->user();
  abort_unless($u->isSuperadmin() || ($u->role==='reseller' && $business->reseller_id===$u->reseller_id),404);
  $request->session()->put('acting_business_id',$business->id);
  return redirect('/dashboard')->with('success','Now managing '.$business->name.'.');
 }
 public function payout(Request $request){
  abort_unless($request->user()->isSuperadmin(),403);
  $data=$request->validate(['reseller_id'=>'required|exists:resellers,id','amount'=>'required|numeric|min:1','method'=>'nullable|string|max:40','reference'=>'nullable|string|max:120']);
  $reseller=Reseller::findOrFail($data['reseller_id']);
  abort_if($data['amount']>$reseller->pendingBalance()+0.001,422,'Payout amount is more than pending commission.');
  $remaining=round((float)$data['amount'],2); $selected=[];
  foreach(ResellerEarning::where('reseller_id',$reseller->id)->where('status','pending')->oldest()->get() as $e){
   if($remaining<=0) break;
   if((float)$e->commission_amount>$remaining+0.001) break;
   $selected[]=$e; $remaining=round($remaining-(float)$e->commission_amount,2);
  }
  abort_if($remaining>0.001,422,'Please pay an amount matching complete pending earnings (oldest first). Pending: ₹'.number_format($reseller->pendingBalance(),2));
  foreach($selected as $e) $e->update(['status'=>'paid','paid_at'=>now()]);
  \App\Services\AuditService::log('reseller.payout',$reseller,['amount'=>$data['amount']]);
  ResellerPayout::create(['reseller_id'=>$reseller->id,'amount'=>$data['amount'],'method'=>$data['method']??'bank','reference'=>$data['reference']??null,'status'=>'paid','paid_at'=>now()]);
  return back()->with('success','Reseller payout recorded.');
 }
}
