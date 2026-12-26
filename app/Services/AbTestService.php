<?php
namespace App\Services;
use App\Models\AbTest;
class AbTestService {
 public function evaluate(AbTest $test, bool $force=false): AbTest {
  if ($test->status==='completed') return $test;
  $a=$test->campaignA; $b=$test->campaignB;
  if (!$force && ($a->leads_count < $test->min_leads || $b->leads_count < $test->min_leads)) {
   $test->update(['decision_note'=>"Waiting for at least {$test->min_leads} enquiries on each ad (A: {$a->leads_count}, B: {$b->leads_count})."]);
   return $test->fresh();
  }
  $aCpl=$a->cpl() ?? PHP_FLOAT_MAX; $bCpl=$b->cpl() ?? PHP_FLOAT_MAX;
  if ($aCpl===$bCpl) { $test->update(['decision_note'=>'Both ads have the same cost per customer. Keep testing or choose manually.']); return $test->fresh(); }
  $winner=$aCpl<$bCpl?$a:$b; $loser=$winner->id===$a->id?$b:$a;
  $note="Winner: {$winner->headline} at ₹".number_format($winner->cpl())." per customer vs ₹".number_format($loser->cpl() ?? 0)." for the other ad.";
  $test->update(['status'=>'completed','winner_campaign_id'=>$winner->id,'ended_at'=>now(),'decision_note'=>$note]);
  if ($test->pause_loser && $loser->status==='active') { $loser->update(['status'=>'paused']); app(MetaSyncService::class)->pushStatus($loser,'paused'); }
  return $test->fresh();
 }
 public function evaluateAll(): int { $n=0; foreach(AbTest::where('status','running')->get() as $t){ $before=$t->status; $this->evaluate($t); if($before!=='completed' && $t->fresh()->status==='completed') $n++; } return $n; }
}
