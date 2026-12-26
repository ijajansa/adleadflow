<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CurrentBusiness;
use App\Models\AutomationRule;
use App\Models\AutomationSuggestion;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\MetaConnection;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\BudgetEstimator;
use App\Services\InsightService;
use App\Services\MetaAdsService;
use App\Services\SimulatorService;
use App\Services\MetaOAuthService;
use App\Services\MetaSyncService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PanelController extends Controller
{
    use CurrentBusiness;

    private function campaignRow(Campaign $c): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'headline' => $c->headline, 'offer_text' => $c->offer_text,
            'city' => $c->city, 'pincode' => $c->pincode, 'radius_km' => $c->radius_km,
            'age_min' => $c->age_min, 'age_max' => $c->age_max, 'gender' => $c->gender,
            'interests' => $c->interests ?? [], 'daily_budget' => (float) $c->daily_budget,
            'days' => $c->days, 'total_budget' => (float) $c->total_budget,
            'est_leads_min' => $c->est_leads_min, 'est_leads_max' => $c->est_leads_max,
            'status' => $c->status, 'mode' => $c->mode, 'spend' => (float) $c->spend,
            'impressions' => $c->impressions, 'clicks' => $c->clicks, 'leads_count' => $c->leads_count,
            'cpl' => $c->cpl(), 'ctr' => $c->ctr(), 'media_path' => $c->media_path,
            'whatsapp_number' => $c->whatsapp_number, 'questions' => $c->questions ?? [],
            'sync_status' => $c->sync_status, 'sync_error' => $c->sync_error, 'meta_status' => $c->meta_status,
            'last_synced_at' => $c->last_synced_at?->format('d M, h:i A'),
            'created_at' => $c->created_at->format('d M Y'),
        ];
    }

    private function leadRow(Lead $l): array
    {
        return [
            'id' => $l->id, 'name' => $l->name, 'phone' => $l->phone, 'city' => $l->city,
            'answers' => $l->answers ?? [], 'status' => $l->status, 'source' => $l->source,
            'campaign' => $l->campaign?->headline, 'wa_link' => $l->waLink(),
            'whatsapp_sent_at' => $l->whatsapp_sent_at?->format('d M, h:i A'),
            'assigned_to' => $l->assigned_to, 'assignee' => $l->assignee?->name, 'score'=>$l->score ?? 0, 'score_label'=>$l->score_label ?? 'cold', 'is_duplicate'=>(bool)($l->is_duplicate ?? false), 'duplicate_of_id'=>$l->duplicate_of_id ?? null, 'followup_due_at'=>$l->followup_due_at?->format('d M, h:i A'),
            'created_at' => $l->created_at->format('d M Y, h:i A'),
        ];
    }

    // ---------- Dashboard ----------
    public function dashboard(Request $request, InsightService $insights)
    {
        $business = $this->business($request);
        $summary = $insights->summary($business);
        $chart = \App\Models\CampaignMetric::whereIn('campaign_id', $business->campaigns()->pluck('id'))
            ->selectRaw('metric_date, SUM(spend) as spend, SUM(leads) as leads')
            ->groupBy('metric_date')->orderByDesc('metric_date')->limit(7)->get()->reverse()->values()
            ->map(fn ($m) => ['date' => \Carbon\Carbon::parse($m->metric_date)->format('d M'), 'spend' => (float) $m->spend, 'leads' => (int) $m->leads]);
        return Inertia::render('panel/dashboard', [
            'stats' => [
                'spend' => $summary['total_spend'], 'leads' => $summary['total_leads'],
                'avg_cpl' => $summary['avg_cpl'], 'wallet' => (float) $business->wallet_balance,
                'active_ads' => $business->campaigns()->where('status', 'active')->count(),
                'new_leads' => $business->leads()->where('status', 'new')->count(),
                'converted' => $business->leads()->where('status', 'converted')->count(),
            ],
            'best_ad' => $summary['best'] ? $this->campaignRow($summary['best']) : null,
            'recent_leads' => $business->leads()->with(['campaign','assignee'])->latest()->limit(6)->get()->map(fn ($l) => $this->leadRow($l)),
            'chart' => $chart,
            'suggestions' => AutomationSuggestion::where('business_id', $business->id)->where('status', 'pending')
                ->latest()->limit(3)->get(),
        ]);
    }

    /** Polling endpoint for new-lead popup + sound. */
    public function leadAlerts(Request $request)
    {
        $business = $this->business($request);
        $after = (int) $request->query('after', 0);
        $leads = $business->leads()->with(['campaign','assignee'])->where('id', '>', $after)->latest('id')->limit(5)->get();
        return response()->json([
            'leads' => $leads->map(fn ($l) => $this->leadRow($l))->values(),
            'latest_id' => (int) ($business->leads()->max('id') ?? 0),
            'new_count' => $business->leads()->where('status', 'new')->count(),
        ]);
    }

    // ---------- Campaigns ----------
    public function campaigns(Request $request)
    {
        $business = $this->business($request);
        $query = $business->campaigns()->latest();
        if ($s = $request->query('status')) $query->where('status', $s);
        if ($q = $request->query('q')) $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('headline', 'like', "%$q%"));
        $page = $query->paginate(10)->withQueryString();
        $page->getCollection()->transform(fn ($c) => $this->campaignRow($c));
        return Inertia::render('panel/campaigns', ['campaigns' => $page, 'filters' => $request->only(['status', 'q'])]);
    }

    public function campaignWizard(Request $request)
    {
        $business = $this->business($request);
        $cfg = config('adleadflow.categories.' . $business->category);
        $template = $request->query('template') ? \App\Models\AdTemplate::where('is_active',true)->where(fn($q)=>$q->whereNull('business_id')->orWhere('business_id',$business->id))->find($request->query('template')) : null;
        return Inertia::render('panel/campaign-wizard', [
            'template' => $template,
            'presets' => [
                'interests' => $cfg['interests'], 'questions' => $cfg['questions'],
                'cpl_min' => $cfg['cpl_min'], 'cpl_max' => $cfg['cpl_max'],
            ],
            'min_daily_budget' => config('adleadflow.min_daily_budget'),
            'meta_status' => $business->metaConnection?->status ?? 'not_connected',
        ]);
    }

    public function storeCampaign(Request $request, MetaAdsService $meta)
    {
        $business = $this->business($request);
        $plan = $business->plan();
        if ($plan && $business->campaigns()->where('status', 'active')->count() >= $plan->max_active_campaigns) {
            return back()->with('error', "Your {$plan->name} plan allows {$plan->max_active_campaigns} running ads. Pause an old ad or upgrade your plan.");
        }
        if (!$business->planActive()) {
            return back()->with('error', 'Your trial/plan has ended. Please choose a plan from Billing to run ads.');
        }
        $data = $request->validate([
            'name' => 'required|string|max:120', 'headline' => 'required|string|max:120',
            'offer_text' => 'nullable|string|max:300',
            'media' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4,mov|max:20480',
            'city' => 'required|string|max:80', 'pincode' => 'nullable|string|regex:/^\d{6}$/',
            'radius_km' => 'required|integer|min:2|max:80',
            'age_min' => 'required|integer|min:13|max:65', 'age_max' => 'required|integer|min:13|max:65|gte:age_min',
            'gender' => 'required|in:all,female,male', 'interests' => 'nullable|array|max:6',
            'interests.*' => 'string|max:60',
            'daily_budget' => 'required|numeric|min:' . config('adleadflow.min_daily_budget') . '|max:50000',
            'days' => 'required|integer|min:1|max:90',
            'whatsapp_number' => 'required|string|regex:/^[6-9]\d{9}$/',
            'questions' => 'nullable|array|max:4', 'questions.*' => 'string|max:120', 'template_id'=>'nullable|integer',
        ], [
            'daily_budget.min' => 'Daily budget should be at least ₹' . config('adleadflow.min_daily_budget') . ' for good results.',
            'whatsapp_number.regex' => 'Enter a correct 10-digit WhatsApp number.',
            'pincode.regex' => 'Pincode should be 6 digits.',
        ]);

        $estimate = BudgetEstimator::estimate($business->category, (float) $data['daily_budget'], (int) $data['days']);
        $mediaPath = null; $mediaType = 'photo';
        if ($request->hasFile('media')) {
            $mediaPath = $request->file('media')->store('campaign-media', 'public');
            $mediaType = str_starts_with($request->file('media')->getMimeType(), 'video') ? 'video' : 'photo';
        }
        $campaign = Campaign::create([
            'business_id' => $business->id, 'created_by' => $request->user()->id,
            'name' => $data['name'], 'headline' => $data['headline'], 'offer_text' => $data['offer_text'] ?? null,
            'media_type' => $mediaType,
            'city' => $data['city'], 'pincode' => $data['pincode'] ?? null, 'radius_km' => $data['radius_km'],
            'age_min' => $data['age_min'], 'age_max' => $data['age_max'], 'gender' => $data['gender'],
            'interests' => $data['interests'] ?? [], 'daily_budget' => $data['daily_budget'], 'days' => $data['days'],
            'total_budget' => $estimate['total_budget'], 'est_leads_min' => $estimate['est_leads_min'],
            'est_leads_max' => $estimate['est_leads_max'], 'whatsapp_number' => $data['whatsapp_number'],
            'questions' => array_values(array_filter($data['questions'] ?? [])),
            'status' => 'active', 'launched_at' => now(), 'template_id'=>\App\Models\AdTemplate::where(fn($q)=>$q->whereNull('business_id')->orWhere('business_id',$business->id))->whereKey($data['template_id'] ?? 0)->value('id'), 'media_path'=> $mediaPath ? '/storage/'.$mediaPath : (\App\Models\AdTemplate::whereKey($data['template_id'] ?? 0)->value('image_path')),
        ]);
        try {
            $launched = $meta->launch($campaign);
            $campaign->update($launched);
        } catch (\Throwable $e) {
            $campaign->update(['status' => 'draft']);
            return redirect('/campaigns')->with('error', 'Ad saved as draft. ' . $e->getMessage());
        }
        $modeMsg = $campaign->fresh()->mode === 'live'
            ? 'Your ad is live on Facebook & Instagram!'
            : 'Your ad is running in demo (simulator) mode — connect Meta to go live for real.';
        \App\Services\AuditService::log('campaign.created',$campaign,['mode'=>$campaign->mode]);
        return redirect('/campaigns')->with('success', $modeMsg);
    }

    private function ownCampaign(Request $request, Campaign $campaign): Campaign
    {
        abort_unless($campaign->business_id === $this->business($request)->id, 404);
        return $campaign;
    }

    public function toggleCampaign(Request $request, Campaign $campaign, MetaSyncService $sync)
    {
        $this->ownCampaign($request, $campaign);
        $new = $campaign->status === 'active' ? 'paused' : 'active';
        $campaign->update(['status' => $new]); \App\Services\AuditService::log('campaign.'.$new,$campaign);
        $error = $sync->pushStatus($campaign, $new);
        if ($error) return back()->with('error', 'Yahan ad ' . $new . ' ho gaya, lekin Meta par problem: ' . $error);
        return back()->with('success', $new === 'paused' ? 'Ad paused. No money will be spent now.' : 'Ad started again.');
    }

    public function updateBudget(Request $request, Campaign $campaign, MetaSyncService $sync)
    {
        $this->ownCampaign($request, $campaign);
        $data = $request->validate(['daily_budget' => 'required|numeric|min:' . config('adleadflow.min_daily_budget') . '|max:50000']);
        $campaign->update(['daily_budget' => $data['daily_budget'], 'total_budget' => $data['daily_budget'] * $campaign->days]);
        $error = $sync->pushBudget($campaign, (float) $data['daily_budget']);
        if ($error) return back()->with('error', 'Budget yahan update ho gaya, lekin Meta par problem: ' . $error);
        return back()->with('success', 'Daily budget updated to ₹' . number_format($data['daily_budget']) . '.');
    }

    public function duplicateCampaign(Request $request, Campaign $campaign)
    {
        $this->ownCampaign($request, $campaign);
        $copy = $campaign->replicate(['meta_campaign_id', 'meta_adset_id', 'meta_ad_id', 'spend', 'impressions', 'clicks', 'leads_count', 'launched_at']);
        $copy->name = $campaign->name . ' (copy)';
        $copy->status = 'paused'; $copy->spend = 0; $copy->impressions = 0; $copy->clicks = 0; $copy->leads_count = 0;
        $copy->save();
        return back()->with('success', 'Ad copied. It is paused — start it when ready.');
    }

    /** Simulator: pretend one day passed for this ad (demo/testing). */
    public function simulateCampaign(Request $request, Campaign $campaign, SimulatorService $sim)
    {
        $this->ownCampaign($request, $campaign);
        abort_if($campaign->mode === 'live', 422, 'Live ads get real data from Meta.');
        $metric = $sim->simulateDay($campaign);
        app(InsightService::class)->runChecks($campaign->business);
        return back()->with('success', "Demo day done: ₹" . number_format($metric->spend) . " spent, {$metric->leads} new enquiries. Check Leads inbox.");
    }

    // ---------- Leads ----------
    public function leads(Request $request)
    {
        $business = $this->business($request);
        $query = $business->leads()->with(['campaign','assignee'])->latest();
        if ($s = $request->query('status')) $query->where('status', $s);
        if ($q = $request->query('q')) $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%"));
        $page = $query->paginate(15)->withQueryString();
        $page->getCollection()->transform(fn ($l) => $this->leadRow($l));
        return Inertia::render('panel/leads', [
            'leads' => $page, 'filters' => $request->only(['status', 'q']),
            'counts' => [
                'all' => $business->leads()->count(), 'new' => $business->leads()->where('status', 'new')->count(),
                'contacted' => $business->leads()->where('status', 'contacted')->count(),
                'converted' => $business->leads()->where('status', 'converted')->count(),
                'lost' => $business->leads()->where('status', 'lost')->count(),
            ],
            'staff' => $business->users()->orderBy('name')->get(['id', 'name', 'role', 'phone']),
            'notifications' => NotificationLog::where('business_id', $business->id)->latest()->limit(8)->get()
                ->map(fn ($n) => ['id' => $n->id, 'to' => $n->to_number, 'status' => $n->status,
                    'delivery_status' => $n->delivery_status, 'error' => $n->error,
                    'created_at' => $n->created_at->format('d M, h:i A')]),
        ]);
    }

    public function updateLeadStatus(Request $request, Lead $lead)
    {
        abort_unless($lead->business_id === $this->business($request)->id, 404);
        $data = $request->validate(['status' => 'required|in:new,contacted,converted,lost']);
        $lead->update(['status' => $data['status'], 'last_contacted_at'=>in_array($data['status'],['contacted','converted'])?now():$lead->last_contacted_at]);
        return back()->with('success', 'Lead marked as ' . $data['status'] . '.');
    }

    // ---------- Automation ----------
    public function automation(Request $request, InsightService $insights)
    {
        $business = $this->business($request);
        $summary = $insights->summary($business);
        return Inertia::render('panel/automation', [
            'ranked' => $summary['ranked']->map(fn ($c) => $this->campaignRow($c))->values(),
            'best_id' => $summary['best']?->id, 'weakest_id' => $summary['weakest']?->id,
            'avg_cpl' => $summary['avg_cpl'], 'total_spend' => $summary['total_spend'], 'total_leads' => $summary['total_leads'],
            'suggestions' => AutomationSuggestion::where('business_id', $business->id)->with('campaign')
                ->latest()->paginate(10)->withQueryString()
                ->through(fn ($s) => [
                    'id' => $s->id, 'type' => $s->type, 'title' => $s->title, 'message' => $s->message,
                    'status' => $s->status, 'campaign' => $s->campaign?->headline,
                    'created_at' => $s->created_at->format('d M Y'),
                ]),
            'rules' => AutomationRule::where('business_id', $business->id)->latest()->get(),
            'settings' => ['auto_apply_enabled'=>(bool)$business->auto_apply_enabled,'weekly_report_enabled'=>(bool)$business->weekly_report_enabled,'followup_reminders_enabled'=>(bool)$business->followup_reminders_enabled,'followup_after_hours'=>(int)($business->followup_after_hours ?? 4)],
            'weekly_reports' => \App\Models\WeeklyReport::where('business_id',$business->id)->latest()->limit(4)->get(),
            'hot_leads' => $business->leads()->where('score_label','hot')->where('is_duplicate',false)->count(),
            'duplicate_leads' => $business->leads()->where('is_duplicate',true)->count(),
        ]);
    }

    public function runAutomation(Request $request, \App\Services\AutomationEngine $engine)
    {
        $r = $engine->run($this->business($request));
        return back()->with('success', "Check done. {$r['suggestions_created']} new suggestion(s), {$r['auto_applied']} auto-applied.");
    }

    public function decideSuggestion(Request $request, AutomationSuggestion $suggestion, InsightService $insights)
    {
        abort_unless($suggestion->business_id === $this->business($request)->id, 404);
        $data = $request->validate(['decision' => 'required|in:approve,dismiss']);
        if ($data['decision'] === 'approve') {
            $insights->apply($suggestion);
            return back()->with('success', 'Done! Suggestion applied.');
        }
        $suggestion->update(['status' => 'dismissed']);
        return back()->with('success', 'Suggestion dismissed.');
    }

    public function storeRule(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'type' => 'required|in:pause_high_cpl,scale_winner',
            'threshold' => 'nullable|numeric|min:10|max:100000',
            'action_value' => 'nullable|numeric|min:5|max:100', 'auto_apply'=>'nullable|boolean', 'cooldown_hours'=>'nullable|integer|min:1|max:168',
        ]);
        AutomationRule::create([
            'business_id' => $business->id, 'type' => $data['type'],
            'name' => $data['type'] === 'pause_high_cpl'
                ? 'Pause ad if cost per customer crosses ₹' . number_format($data['threshold'] ?? 150)
                : 'Grow best ad budget by ' . (int) ($data['action_value'] ?? 20) . '%',
            'threshold' => $data['threshold'] ?? 150, 'action_value' => $data['action_value'] ?? 20, 'enabled' => true, 'auto_apply'=>(bool)($data['auto_apply'] ?? false), 'cooldown_hours'=>$data['cooldown_hours'] ?? 24,
        ]);
        return back()->with('success', 'Rule saved.'.(!empty($data['auto_apply'])?' Auto-apply is ON (owner master switch also required).':' We will ask your permission before applying it.'));
    }

    public function toggleRule(Request $request, AutomationRule $rule)
    {
        abort_unless($rule->business_id === $this->business($request)->id, 404);
        $rule->update(['enabled' => !$rule->enabled]);
        return back()->with('success', $rule->enabled ? 'Rule turned ON.' : 'Rule turned OFF.');
    }

    // ---------- Meta connection ----------
    public function metaConnect(Request $request, MetaOAuthService $oauth)
    {
        $business = $this->business($request);
        $conn = $business->metaConnection ?? MetaConnection::create(['business_id' => $business->id]);
        return Inertia::render('panel/meta-connect', [
            'connection' => [
                'mode' => $conn->mode, 'page_id' => $conn->page_id, 'page_name' => $conn->page_name,
                'instagram_username' => $conn->instagram_username, 'instagram_id' => $conn->instagram_id,
                'ad_account_id' => $conn->ad_account_id,
                'status' => $conn->status, 'has_token' => (bool) $conn->access_token,
                'connected_at' => $conn->connected_at?->format('d M Y'),
                'meta_user_name' => $conn->meta_user_name,
                'token_expires_at' => $conn->token_expires_at?->format('d M Y'),
                'token_warning' => $oauth->tokenWarning($conn),
                'scopes' => $conn->scopes ?? [],
                'available_pages' => collect($conn->available_pages ?? [])->map(fn ($p) => ['id' => $p['id'], 'name' => $p['name'] ?? $p['id']])->values(),
                'available_ad_accounts' => collect($conn->available_ad_accounts ?? [])->map(fn ($a) => ['id' => $a['id'], 'name' => $a['name'] ?? $a['id'], 'currency' => $a['currency'] ?? null])->values(),
                'available_instagram' => $conn->available_instagram ?? [],
                'last_sync_at' => $conn->last_sync_at?->format('d M, h:i A'),
                'last_sync_status' => $conn->last_sync_status, 'last_sync_error' => $conn->last_sync_error,
            ],
            'simulator_global' => (bool) config('adleadflow.meta.simulator'),
            'oauth_configured' => $oauth->configured(),
            'oauth_redirect' => $oauth->redirectUri(),
            'scopes_required' => config('adleadflow.meta.scopes'),
            'sync_logs' => \App\Models\SyncLog::where('business_id', $business->id)->latest()->limit(8)->get()
                ->map(fn ($l) => ['id' => $l->id, 'type' => $l->type, 'status' => $l->status, 'message' => $l->message,
                    'records' => $l->records, 'created_at' => $l->created_at->format('d M, h:i A')]),
        ]);
    }

    public function saveMetaConnect(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'mode' => 'required|in:own,agency', 'page_id' => 'nullable|string|max:40',
            'page_name' => 'nullable|string|max:120', 'instagram_username' => 'nullable|string|max:60',
            'ad_account_id' => 'nullable|string|max:40', 'access_token' => 'nullable|string|max:500',
            'use_simulator' => 'nullable|boolean',
        ]);
        $conn = $business->metaConnection ?? new MetaConnection(['business_id' => $business->id]);
        $conn->fill(collect($data)->except(['access_token', 'use_simulator'])->all());
        if (!empty($data['access_token'])) $conn->access_token = $data['access_token'];
        if ($request->boolean('use_simulator')) {
            $conn->status = 'simulator'; $conn->connected_at = now();
        } elseif ($conn->ad_account_id && $conn->access_token) {
            $conn->status = 'connected'; $conn->connected_at = now();
        } else {
            $conn->status = 'not_connected';
        }
        $conn->save();
        $msg = match ($conn->status) {
            'connected' => 'Meta account saved. Ads will go live once simulator mode is turned off by admin.',
            'simulator' => 'Demo (simulator) mode ON. You can test everything safely.',
            default => 'Details saved. Add ad account ID + token, or turn on demo mode.',
        };
        return back()->with('success', $msg);
    }

    // ---------- Billing / wallet / profile / staff ----------
    public function billing(Request $request)
    {
        $business = $this->business($request);
        return Inertia::render('panel/billing', [
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
            'payments' => Payment::where('business_id', $business->id)->latest()->paginate(10)->withQueryString(),
            'wallet_txns' => WalletTransaction::where('business_id', $business->id)->latest()->limit(10)->get(),
            'razorpay_ready' => (bool) (config('adleadflow.razorpay.key') && config('adleadflow.razorpay.secret')),
            'razorpay_key' => config('adleadflow.razorpay.key'),
            'billing_profile' => ['gstin' => $business->gstin, 'low_balance_threshold' => (float) $business->low_balance_threshold],
            'wallet_debits' => WalletTransaction::where('business_id', $business->id)->where('type', 'debit')
                ->latest()->limit(10)->get(),
        ]);
    }

    /** Direct test-mode payment (when Razorpay keys absent). Live flow: /billing/order + checkout + /billing/verify. */
    public function pay(Request $request, RazorpayService $rzp)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'purpose' => 'required|in:plan,wallet', 'plan_slug' => 'nullable|exists:plans,slug',
            'amount' => 'nullable|numeric|min:100|max:100000',
        ]);
        if ($rzp->configured()) {
            return back()->with('error', 'Live payment ke liye Razorpay checkout use karo (button dobara dabao).');
        }
        $amount = $data['purpose'] === 'plan'
            ? (float) Plan::where('slug', $data['plan_slug'])->firstOrFail()->price_monthly
            : (float) $data['amount'];
        $payment = Payment::create([
            'business_id' => $business->id, 'purpose' => $data['purpose'],
            'plan_slug' => $data['plan_slug'] ?? null, 'amount' => $amount,
            'gateway' => 'test', 'status' => 'pending',
        ]);
        $rzp->complete($payment);
        return back()->with('success', $data['purpose'] === 'plan'
            ? 'Payment done (test mode). Your plan is active for 1 month. GST invoice neeche hai.'
            : '₹' . number_format($amount) . ' added to your wallet (test mode). GST invoice neeche hai.');
    }

    public function profile(Request $request)
    {
        $business = $this->business($request);
        return Inertia::render('panel/profile', [
            'categories' => collect(config('adleadflow.categories'))->map(fn ($c, $k) => ['value' => $k, 'label' => $c['label']])->values(),
            'staff' => $business->users()->orderBy('id')->get(['id', 'name', 'email', 'role', 'phone']),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category' => ['required', Rule::in(array_keys(config('adleadflow.categories')))],
            'city' => 'required|string|max:80', 'whatsapp_number' => 'required|string|regex:/^[6-9]\d{9}$/',
        ]);
        $business->update($data);
        return back()->with('success', 'Business details saved.');
    }

    public function addStaff(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);
        User::create([
            'business_id' => $business->id, 'name' => $data['name'], 'email' => $data['email'],
            'role' => 'staff', 'password' => Hash::make($data['password']),
        ]);
        return back()->with('success', 'Staff login created. They can see ads and leads, but not billing.');
    }

    // ---------- Superadmin ----------
    public function admin(Request $request)
    {
        $businesses = Business::withCount(['campaigns', 'leads'])->latest()
            ->paginate(15)->withQueryString()
            ->through(fn ($b) => [
                'id' => $b->id, 'name' => $b->name, 'category' => $b->categoryLabel(), 'city' => $b->city,
                'whatsapp_number' => $b->whatsapp_number, 'plan_slug' => $b->plan_slug,
                'plan_active' => $b->planActive(), 'wallet_balance' => (float) $b->wallet_balance,
                'campaigns_count' => $b->campaigns_count, 'leads_count' => $b->leads_count,
                'owner' => $b->owner?->email, 'created_at' => $b->created_at->format('d M Y'),
            ]);
        return Inertia::render('panel/admin', [
            'businesses' => $businesses,
            'totals' => [
                'businesses' => Business::count(), 'campaigns' => Campaign::count(),
                'leads' => Lead::count(), 'revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
            ],
            'plans' => Plan::orderBy('price_monthly')->get(),
        ]);
    }

    public function actAsBusiness(Request $request, Business $business)
    {
        $request->session()->put('acting_business_id', $business->id);
        return redirect('/dashboard')->with('success', 'Now viewing as ' . $business->name . ' (superadmin parity).');
    }
}
