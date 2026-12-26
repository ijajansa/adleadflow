<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Concerns\CurrentBusiness;
use App\Models\AbTest;
use App\Models\AdTemplate;
use App\Models\Campaign;
use App\Services\AbTestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
class Phase4Controller extends Controller {
 use CurrentBusiness;
 private function campaignRow(Campaign $c): array { return ['id'=>$c->id,'name'=>$c->name,'headline'=>$c->headline,'offer_text'=>$c->offer_text,'status'=>$c->status,'daily_budget'=>(float)$c->daily_budget,'spend'=>(float)$c->spend,'leads_count'=>$c->leads_count,'cpl'=>$c->cpl(),'variant_label'=>$c->variant_label]; }
 public function templates(Request $request){
  $b=$this->business($request); $cat=$request->query('category',$b->category);
  $templates=AdTemplate::where('is_active',true)->where(fn($q)=>$q->whereNull('business_id')->orWhere('business_id',$b->id))
   ->when($cat!=='all',fn($q)=>$q->where('category',$cat))->orderByDesc('is_system')->latest()->paginate(12)->withQueryString();
  return Inertia::render('panel/templates',['templates'=>$templates,'category'=>$cat,'categories'=>collect(config('adleadflow.categories'))->map(fn($c,$k)=>['slug'=>$k,'label'=>$c['label']])->values(),'business_category'=>$b->category]);
 }
 public function storeTemplate(Request $request){
  $b=$this->business($request);
  $data=$request->validate(['name'=>'required|string|max:120','headline'=>'required|string|max:120','offer_text'=>'nullable|string|max:300','category'=>'required|string|max:40','media'=>'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:5120']);
  $path=null; if($request->hasFile('media')) $path='/storage/'.$request->file('media')->store('template-media','public');
  AdTemplate::create(['business_id'=>$b->id,'category'=>$data['category'],'name'=>$data['name'],'headline'=>$data['headline'],'offer_text'=>$data['offer_text']??null,'image_path'=>$path,'emoji'=>'📣','interests'=>config('adleadflow.categories.'.$data['category'].'.interests',[]),'questions'=>config('adleadflow.categories.'.$data['category'].'.questions',[]),'is_system'=>false]);
  return back()->with('success','Template saved. You can use it for new ads.');
 }
 public function abTests(Request $request){
  $b=$this->business($request);
  $tests=AbTest::where('business_id',$b->id)->with(['campaignA','campaignB','winner'])->latest()->paginate(10)->withQueryString()
   ->through(fn($t)=>['id'=>$t->id,'name'=>$t->name,'status'=>$t->status,'min_leads'=>$t->min_leads,'pause_loser'=>(bool)$t->pause_loser,'decision_note'=>$t->decision_note,'a'=>$this->campaignRow($t->campaignA),'b'=>$this->campaignRow($t->campaignB),'winner'=>$t->winner?$this->campaignRow($t->winner):null,'created_at'=>$t->created_at->format('d M Y')]);
  return Inertia::render('panel/ab-tests',['tests'=>$tests,'campaigns'=>$b->campaigns()->latest()->get()->map(fn($c)=>$this->campaignRow($c))]);
 }
 public function storeAbTest(Request $request){
  $b=$this->business($request);
  $data=$request->validate(['name'=>'required|string|max:120','campaign_a_id'=>'required|integer','mode'=>'required|in:existing,variant','campaign_b_id'=>'nullable|integer','variant_headline'=>'nullable|string|max:120','variant_offer'=>'nullable|string|max:300','min_leads'=>'nullable|integer|min:1|max:1000','pause_loser'=>'nullable|boolean']);
  $a=Campaign::where('business_id',$b->id)->findOrFail($data['campaign_a_id']);
  if($data['mode']==='variant'){
   abort_unless(filled($data['variant_headline']??null),422,'Variant headline is required.');
   $copy=$a->replicate(['meta_campaign_id','meta_adset_id','meta_ad_id','spend','impressions','clicks','leads_count','launched_at']);
   $copy->name=$a->name.' — Variant B'; $copy->headline=$data['variant_headline']; $copy->offer_text=$data['variant_offer']??$a->offer_text;
   $copy->status='active'; $copy->spend=0;$copy->impressions=0;$copy->clicks=0;$copy->leads_count=0;$copy->variant_label='B';$copy->save();
   $bCampaign=$copy;
  } else {
   $bCampaign=Campaign::where('business_id',$b->id)->findOrFail($data['campaign_b_id']);
   abort_if($bCampaign->id===$a->id,422,'Choose two different ads.');
  }
  $a->update(['variant_label'=>'A']);
  $test=AbTest::create(['business_id'=>$b->id,'name'=>$data['name'],'campaign_a_id'=>$a->id,'campaign_b_id'=>$bCampaign->id,'min_leads'=>$data['min_leads']??20,'pause_loser'=>(bool)($data['pause_loser']??false),'started_at'=>now()]);
  $a->update(['ab_test_id'=>$test->id]); $bCampaign->update(['ab_test_id'=>$test->id,'variant_label'=>'B']);
  return back()->with('success','A/B test started. Winner will be declared after enough enquiries.');
 }
 public function evaluateAbTest(Request $request, AbTest $test, AbTestService $service){
  abort_unless($test->business_id===$this->business($request)->id,404);
  $force=$request->boolean('force');
  $result=$service->evaluate($test,$force);
  return back()->with('success',$result->decision_note ?: 'A/B test checked.');
 }
}
