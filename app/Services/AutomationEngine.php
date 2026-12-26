<?php
namespace App\Services;
use App\Models\AutomationRun;
use App\Models\AutomationSuggestion;
use App\Models\Business;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\WeeklyReport;
use Illuminate\Support\Facades\Mail;

class AutomationEngine
{
    public function __construct(private InsightService $insights, private WhatsAppService $whatsapp) {}

    /** Run checks; auto-apply only rule suggestions when owner enabled both switches. Cooldown+dedupe safe. */
    public function run(Business $business): array
    {
        $created = $this->insights->runChecks($business);
        $applied = 0;
        if ($business->auto_apply_enabled) {
            $rules = \App\Models\AutomationRule::where('business_id',$business->id)->where('enabled',true)->where('auto_apply',true)->get();
            foreach ($rules as $rule) {
                if ($rule->last_auto_applied_at && $rule->last_auto_applied_at->gt(now()->subHours(max(1,(int)$rule->cooldown_hours)))) continue;
                $suggestions = AutomationSuggestion::where('business_id',$business->id)->where('status','pending')
                    ->where('type','rule_'.($rule->type==='pause_high_cpl'?'pause':'scale').'_'.$rule->id)->get();
                foreach ($suggestions as $s) {
                    $key = 'autoapply:'.$rule->id.':'.$s->campaign_id.':'.now()->toDateString();
                    if (AutomationRun::where('dedupe_key',$key)->exists()) continue;
                    $this->insights->apply($s);
                    AutomationRun::create(['business_id'=>$business->id,'kind'=>'auto_apply','dedupe_key'=>$key,'ran_at'=>now(),
                        'payload'=>['rule_id'=>$rule->id,'suggestion_id'=>$s->id,'campaign_id'=>$s->campaign_id]]);
                    $rule->update(['last_auto_applied_at'=>now()]);
                    $applied++;
                }
            }
        }
        return ['suggestions_created'=>$created,'auto_applied'=>$applied];
    }

    public function followupReminders(?Business $only = null): int
    {
        $sent = 0;
        $businesses = $only ? collect([$only]) : Business::where('status','active')->where('followup_reminders_enabled',true)->get();
        foreach ($businesses as $business) {
            if ($business->followup_reminders_enabled === false) continue;
            $leads = Lead::where('business_id',$business->id)->where('is_duplicate',false)
                ->whereIn('status',['new','contacted'])->whereNotNull('followup_due_at')
                ->where('followup_due_at','<=',now())
                ->where(fn($q)=>$q->whereNull('followup_reminded_at')->orWhere('followup_reminded_at','<',now()->subDay()))
                ->orderByDesc('score')->limit(50)->get();
            foreach ($leads as $lead) {
                $key = 'followup:'.$lead->id.':'.now()->toDateString();
                if (AutomationRun::where('dedupe_key',$key)->exists()) continue;
                $msg = "⏰ Follow-up reminder\n{$lead->name} ({$lead->phone}) is waiting. Lead score: {$lead->score}/100 ({$lead->score_label}).\nChat: ".$lead->waLink();
                $this->whatsapp->sendOwnerMessage($business,$msg,'followup_reminder',$lead);
                AutomationRun::create(['business_id'=>$business->id,'kind'=>'followup_reminder','dedupe_key'=>$key,'ran_at'=>now(),'payload'=>['lead_id'=>$lead->id]]);
                $lead->update(['followup_reminded_at'=>now()]);
                $sent++;
            }
        }
        return $sent;
    }

    public function weeklyReport(Business $business, bool $force=false): ?WeeklyReport
    {
        if ($business->weekly_report_enabled === false && !$force) return null;
        $start = now()->startOfWeek(); $end = now()->endOfWeek();
        $existing = WeeklyReport::where('business_id',$business->id)->whereDate('week_start',$start->toDateString())->first();
        if ($existing && !$force) return $existing;
        $metrics = \App\Models\CampaignMetric::whereIn('campaign_id',$business->campaigns()->pluck('id'))
            ->whereBetween('metric_date',[$start->toDateString(),$end->toDateString()]);
        $spend = (float)(clone $metrics)->sum('spend'); $leads = (int)(clone $metrics)->sum('leads');
        $summary = $this->insights->summary($business);
        $payload = [
            'spend'=>$spend,'leads'=>$leads,'cpl'=>$leads?round($spend/$leads,2):null,
            'converted'=>Lead::where('business_id',$business->id)->where('status','converted')->whereBetween('created_at',[$start,$end])->count(),
            'hot_leads'=>Lead::where('business_id',$business->id)->where('score_label','hot')->whereBetween('created_at',[$start,$end])->count(),
            'best_ad'=>$summary['best']?->headline,'best_cpl'=>$summary['best']?->cpl(),
            'weakest_ad'=>$summary['weakest']?->headline,'weakest_cpl'=>$summary['weakest']?->cpl(),
            'suggestion'=> $summary['best'] ? 'Increase budget on your best ad and follow up hot leads first.' : 'Run an ad to start getting enquiries.',
        ];
        $report = WeeklyReport::updateOrCreate(
            ['business_id'=>$business->id,'week_start'=>$start->toDateString()],
            ['week_end'=>$end->toDateString(),'payload'=>$payload]
        );
        if ($report->sent_at && !$force) return $report;
        $msg = "📊 Weekly AdLeadFlow report ({$start->format('d M')} - {$end->format('d M')})\nSpend: ₹".number_format($spend)."\nEnquiries: {$leads}\nCost per customer: ".($payload['cpl']?'₹'.number_format($payload['cpl']):'-')."\nBest ad: ".($payload['best_ad']?:'-')."\nTip: {$payload['suggestion']}";
        $log = $this->whatsapp->sendOwnerMessage($business,$msg,'weekly_report');
        $emailStatus = 'simulated';
        $owner = $business->owner;
        if ($owner?->email && config('mail.default') !== 'log') {
            try { Mail::raw($msg, fn($m)=>$m->to($owner->email)->subject('Your weekly AdLeadFlow report')); $emailStatus='sent'; }
            catch (\Throwable $e) { $emailStatus='failed'; }
        }
        NotificationLog::create(['business_id'=>$business->id,'channel'=>'email','to_number'=>substr($owner?->email ?? '',0,20),'message'=>$msg,'status'=>$emailStatus]);
        $report->update(['whatsapp_status'=>$log->status,'email_status'=>$emailStatus,'sent_at'=>now()]);
        return $report->fresh();
    }

    public function weeklyReports(): int
    {
        $count=0;
        foreach (Business::where('status','active')->where('weekly_report_enabled',true)->get() as $b) {
            $before = WeeklyReport::where('business_id',$b->id)->whereDate('week_start',now()->startOfWeek()->toDateString())->whereNotNull('sent_at')->exists();
            $this->weeklyReport($b);
            if (!$before) $count++;
        }
        return $count;
    }
}
