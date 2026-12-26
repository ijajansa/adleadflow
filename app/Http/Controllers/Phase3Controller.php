<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Concerns\CurrentBusiness;
use App\Models\AutomationRule;
use App\Services\AutomationEngine;
use Illuminate\Http\Request;
class Phase3Controller extends Controller {
 use CurrentBusiness;
 public function settings(Request $request){
  $b=$this->business($request);
  $data=$request->validate(['auto_apply_enabled'=>'boolean','weekly_report_enabled'=>'boolean','followup_reminders_enabled'=>'boolean','followup_after_hours'=>'nullable|integer|min:1|max:72']);
  $b->update($data);
  return back()->with('success','Automation settings saved.');
 }
 public function toggleAutoApply(Request $request, AutomationRule $rule){
  abort_unless($rule->business_id===$this->business($request)->id,404);
  $rule->update(['auto_apply'=>!$rule->auto_apply]);
  return back()->with('success',$rule->auto_apply?'Auto-apply turned ON for this rule.':'Auto-apply turned OFF for this rule.');
 }
 public function weeklyReport(Request $request, AutomationEngine $engine){
  $report=$engine->weeklyReport($this->business($request), true);
  return back()->with('success','Weekly report sent (WhatsApp: '.$report->whatsapp_status.', Email: '.$report->email_status.').');
 }
 public function followups(Request $request, AutomationEngine $engine){
  $n=$engine->followupReminders($this->business($request));
  return back()->with('success',$n.' follow-up reminder(s) sent.');
 }
}
