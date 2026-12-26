<?php
namespace Database\Seeders;

use App\Models\AbTest;
use App\Models\AdTemplate;
use App\Models\AutomationRule;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\Lead;
use App\Models\MetaConnection;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Reseller;
use App\Models\ResellerEarning;
use App\Models\ResellerPayout;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\SyncLog;
use App\Models\WhatsAppSetting;
use App\Services\InsightService;
use App\Services\SimulatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Idempotent: safe to re-run. Demo numbers reconcile (metrics = campaign totals = lead rows). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['slug' => 'trial', 'name' => 'Free Trial (14 days)', 'price_monthly' => 0, 'max_active_campaigns' => 1, 'max_leads_month' => 50,
             'features' => ['1 running ad', 'Leads on WhatsApp', 'Demo mode testing']],
            ['slug' => 'basic', 'name' => 'Basic', 'price_monthly' => 499, 'max_active_campaigns' => 3, 'max_leads_month' => 300,
             'features' => ['3 running ads', 'Leads on WhatsApp', 'Best / weak ad report', 'Wallet recharge']],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 999, 'max_active_campaigns' => 10, 'max_leads_month' => 2000,
             'features' => ['10 running ads', 'Leads on WhatsApp', 'Auto rules (pause weak, grow best)', 'Staff login', 'Priority support']],
        ] as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + ['is_active' => true]);
        }

        User::updateOrCreate(['email' => 'admin@adleadflow.test'], [
            'name' => 'AdLeadFlow Admin', 'role' => 'superadmin', 'phone' => '9000000001',
            'password' => Hash::make('password'),
        ]);

        // --- Main demo business: salon in a tier-3 city ---
        $salon = Business::updateOrCreate(['name' => 'Glow Studio Salon'], [
            'category' => 'salon', 'city' => 'Satna', 'whatsapp_number' => '9876543210',
            'plan_slug' => 'pro', 'plan_expires_at' => now()->addDays(24), 'wallet_balance' => 2500, 'status' => 'active',
        ]);
        User::updateOrCreate(['email' => 'owner@adleadflow.test'], [
            'business_id' => $salon->id, 'name' => 'Priya Sharma', 'role' => 'owner',
            'phone' => '9876543210', 'password' => Hash::make('password'),
        ]);
        User::updateOrCreate(['email' => 'staff@adleadflow.test'], [
            'business_id' => $salon->id, 'name' => 'Ritu Verma', 'role' => 'staff',
            'phone' => '9876543211', 'password' => Hash::make('password'),
        ]);
        MetaConnection::updateOrCreate(['business_id' => $salon->id], [
            'mode' => 'own', 'page_name' => 'Glow Studio Salon Satna', 'instagram_username' => '@glowstudio.satna',
            'status' => 'simulator', 'connected_at' => now()->subDays(7),
        ]);

        if ($salon->campaigns()->count() === 0) {
            // spend / leads chosen so CPLs are clean: 50, 70, 140 (weak), 40 (best)
            $defs = [
                ['name' => 'Bridal Makeup Offer', 'headline' => 'Bridal Makeup only ₹4,999 — Book your date!', 'offer' => 'Free hair styling + saree draping with every bridal booking this month.',
                 'daily' => 600, 'spend' => 4200, 'leads' => 84, 'imp' => 68400, 'clicks' => 1428, 'gender' => 'female', 'age' => [20, 38]],
                ['name' => 'Haircut Offer', 'headline' => 'Haircut + Hair Spa only ₹499', 'offer' => 'Walk-in offer, Monday to Friday. No waiting with appointment.',
                 'daily' => 400, 'spend' => 2800, 'leads' => 40, 'imp' => 41200, 'clicks' => 860, 'gender' => 'all', 'age' => [16, 45]],
                ['name' => 'Facial Glow', 'headline' => 'Get glowing skin in one sitting', 'offer' => 'Premium facial with free skin check.',
                 'daily' => 500, 'spend' => 3500, 'leads' => 25, 'imp' => 38900, 'clicks' => 512, 'gender' => 'female', 'age' => [22, 50]],
                ['name' => 'Nail Art', 'headline' => 'Nail Art starting ₹299 — 100+ designs', 'offer' => 'Gel nail art with free removal on next visit.',
                 'daily' => 300, 'spend' => 1120, 'leads' => 28, 'imp' => 21400, 'clicks' => 604, 'gender' => 'female', 'age' => [16, 35]],
            ];
            $phoneSeq = 9000001000;
            foreach ($defs as $d) {
                $campaign = Campaign::create([
                    'business_id' => $salon->id, 'name' => $d['name'], 'headline' => $d['headline'],
                    'offer_text' => $d['offer'], 'city' => 'Satna', 'pincode' => '485001', 'radius_km' => 12,
                    'age_min' => $d['age'][0], 'age_max' => $d['age'][1], 'gender' => $d['gender'],
                    'interests' => ['Beauty parlour', 'Bridal makeup'], 'daily_budget' => $d['daily'], 'days' => 14,
                    'total_budget' => $d['daily'] * 14,
                    'est_leads_min' => (int) floor($d['daily'] * 14 / 90), 'est_leads_max' => (int) ceil($d['daily'] * 14 / 40),
                    'whatsapp_number' => '9876543210',
                    'questions' => ['Which service do you want?', 'When do you want to visit?'],
                    'status' => 'active', 'mode' => 'simulator',
                    'meta_campaign_id' => 'sim_camp_' . strtolower(str_replace(' ', '', $d['name'])),
                    'meta_adset_id' => 'sim_adset_' . strtolower(str_replace(' ', '', $d['name'])),
                    'meta_ad_id' => 'sim_ad_' . strtolower(str_replace(' ', '', $d['name'])),
                    'spend' => $d['spend'], 'impressions' => $d['imp'], 'clicks' => $d['clicks'],
                    'leads_count' => $d['leads'], 'launched_at' => now()->subDays(7),
                    'created_at' => now()->subDays(7), 'updated_at' => now(),
                ]);
                // 7 daily metric rows summing EXACTLY to campaign totals.
                foreach ($this->split($d['spend'], 7) as $i => $spendDay) {
                    CampaignMetric::create([
                        'campaign_id' => $campaign->id, 'metric_date' => now()->subDays(6 - $i)->toDateString(),
                        'spend' => $spendDay,
                        'leads' => $this->split($d['leads'], 7)[$i],
                        'impressions' => $this->split($d['imp'], 7)[$i],
                        'clicks' => $this->split($d['clicks'], 7)[$i],
                    ]);
                }
                // Lead rows = leads_count, spread over the week, mixed statuses.
                for ($i = 0; $i < $d['leads']; $i++) {
                    $status = $i % 10 < 4 ? 'new' : ($i % 10 < 7 ? 'contacted' : ($i % 10 < 9 ? 'converted' : 'lost'));
                    $lead = Lead::create([
                        'business_id' => $salon->id, 'campaign_id' => $campaign->id,
                        'name' => SimulatorService::FIRST[($phoneSeq + $i) % 30] . ' ' . SimulatorService::LAST[($phoneSeq + $i) % 20],
                        'phone' => (string) ($phoneSeq++), 'city' => 'Satna',
                        'answers' => [
                            ['question' => 'Which service do you want?', 'answer' => $d['name']],
                            ['question' => 'When do you want to visit?', 'answer' => SimulatorService::ANSWERS[$i % 8]],
                        ],
                        'status' => $status, 'source' => 'simulator',
                        'whatsapp_sent_at' => now()->subDays($i % 7), 'followup_due_at' => now()->subDays($i % 7)->subHours($i % 12)->addHours(4),
                        'created_at' => now()->subDays($i % 7)->subHours($i % 12)->subMinutes(($i * 17) % 55),
                        'updated_at' => now()->subDays($i % 7),
                    ]);
                    if ($i < 3) {
                        NotificationLog::create([
                            'business_id' => $salon->id, 'lead_id' => $lead->id, 'channel' => 'whatsapp',
                            'to_number' => '919876543210', 'status' => 'simulated', 'wa_link' => $lead->waLink(),
                            'message' => "🔔 New customer enquiry on AdLeadFlow!\nName: {$lead->name}\nPhone: {$lead->phone}",
                        ]);
                    }
                }
            }
            AutomationRule::create(['business_id' => $salon->id, 'name' => 'Pause ad if cost per customer crosses ₹120',
                'type' => 'pause_high_cpl', 'threshold' => 120, 'action_value' => 20, 'enabled' => true]);
            AutomationRule::create(['business_id' => $salon->id, 'name' => 'Grow best ad budget by 20%',
                'type' => 'scale_winner', 'threshold' => 0, 'action_value' => 20, 'enabled' => true]);
            Payment::create(['business_id' => $salon->id, 'purpose' => 'plan', 'plan_slug' => 'pro',
                'amount' => 999, 'gateway' => 'test', 'gateway_ref' => 'pay_demo_pro_001', 'status' => 'paid']);
            Payment::create(['business_id' => $salon->id, 'purpose' => 'wallet',
                'amount' => 2500, 'gateway' => 'test', 'gateway_ref' => 'pay_demo_wallet_001', 'status' => 'paid']);
            WalletTransaction::create(['business_id' => $salon->id, 'type' => 'credit', 'amount' => 2500,
                'balance_after' => 2500, 'reason' => 'Wallet recharge']);
            app(InsightService::class)->runChecks($salon);
        }

        // Phase 2 demo: WhatsApp settings (not configured), sync log, GST invoices on demo payments.
        WhatsAppSetting::updateOrCreate(['business_id' => $salon->id], [
            'display_phone' => '+91 98765 43210', 'verified_name' => 'Glow Studio Salon',
            'template_name' => 'new_lead_alert', 'template_language' => 'en', 'status' => 'not_configured',
        ]);
        if (SyncLog::where('business_id', $salon->id)->count() === 0) {
            SyncLog::create(['business_id' => $salon->id, 'type' => 'insights', 'status' => 'skipped',
                'message' => 'Live Meta connected nahi hai, isliye sync skip hua. Demo data simulator se aata hai.', 'records' => 0]);
        }
        foreach (Payment::where('business_id', $salon->id)->whereNull('invoice_number')->get() as $pay) {
            $taxable = round($pay->amount * 100 / 118, 2);
            $pay->update(['taxable_amount' => $taxable, 'gst_amount' => round($pay->amount - $taxable, 2),
                'invoice_number' => 'ALF-' . now()->format('Y') . '-' . str_pad((string) $pay->id, 6, '0', STR_PAD_LEFT),
                'invoice_issued_at' => $pay->created_at]);
        }
        // Demo staff gets a few assigned leads (newest first list shows assignment).
        $staff = User::where('email', 'staff@adleadflow.test')->first();
        if ($staff && Lead::where('business_id', $salon->id)->whereNotNull('assigned_to')->count() === 0) {
            Lead::where('business_id', $salon->id)->latest()->limit(5)
                ->update(['assigned_to' => $staff->id, 'assigned_at' => now()]);
        }

        // --- Two more fictional businesses for superadmin view ---
        foreach ([
            ['name' => 'Success Point Coaching', 'category' => 'coaching', 'city' => 'Rewa', 'wa' => '9822011223',
             'owner' => 'Amit Gupta', 'email' => 'coaching@adleadflow.test', 'plan' => 'basic'],
            ['name' => 'City Care Clinic', 'category' => 'clinic', 'city' => 'Jabalpur', 'wa' => '9822033445',
             'owner' => 'Dr. Neha Patel', 'email' => 'clinic@adleadflow.test', 'plan' => 'trial'],
        ] as $b) {
            $business = Business::updateOrCreate(['name' => $b['name']], [
                'category' => $b['category'], 'city' => $b['city'], 'whatsapp_number' => $b['wa'],
                'plan_slug' => $b['plan'],
                'trial_ends_at' => $b['plan'] === 'trial' ? now()->addDays(9) : null,
                'plan_expires_at' => $b['plan'] === 'trial' ? null : now()->addDays(18),
                'wallet_balance' => 800, 'status' => 'active',
            ]);
            User::updateOrCreate(['email' => $b['email']], [
                'business_id' => $business->id, 'name' => $b['owner'], 'role' => 'owner',
                'phone' => $b['wa'], 'password' => Hash::make('password'),
            ]);
            MetaConnection::updateOrCreate(['business_id' => $business->id], ['mode' => 'agency', 'status' => 'not_connected']);
        }



        // Phase 5: demo reseller/agency with client businesses + commission (idempotent).
        if (\Illuminate\Support\Facades\Schema::hasTable('resellers')) {
            $reseller = Reseller::updateOrCreate(['email'=>'agency@adleadflow.test'],[
                'name'=>'Satna Digital Agency','phone'=>'9822000001','code'=>'SATNA20','commission_percent'=>20,'status'=>'active','payout_method'=>'bank']);
            User::updateOrCreate(['email'=>'agency@adleadflow.test'],[
                'reseller_id'=>$reseller->id,'business_id'=>null,'name'=>'Satna Digital Agency','role'=>'reseller',
                'phone'=>'9822000001','password'=>Hash::make('password')]);
            foreach (['Glow Studio Salon','Success Point Coaching','City Care Clinic'] as $bizName) {
                Business::where('name',$bizName)->update(['reseller_id'=>$reseller->id]);
            }
            // Commission is plan-fee only: demo ₹999 plan at 20% = ₹199.80
            // pending; the ₹2,500 wallet recharge earns ₹0 commission.
            $resellerService = app(\App\Services\ResellerService::class);
            $resellerService->reconcileUnpaidNonPlanCommissions();
            // Undo the old seeded demo payout so the demo pending balance is
            // the plan commission itself (₹199.80), not the wallet amount.
            $demoPayout = ResellerPayout::where('reseller_id',$reseller->id)->where('reference','DEMO-UTR-001')->first();
            if ($demoPayout) {
                $demoPayout->delete();
                ResellerEarning::where('reseller_id',$reseller->id)->where('status','paid')
                    ->whereIn('payment_id', Payment::where('purpose','plan')->select('id'))
                    ->oldest()->first()?->update(['status'=>'pending','paid_at'=>null]);
            }
            $resellerService->accrueAll();
        }

        // Phase 4: ready-made templates per category + demo A/B test (idempotent).
        if (\Illuminate\Support\Facades\Schema::hasTable('ad_templates')) {
            $tpl = [
                'salon' => [['Bridal Glow Package','Bridal Makeup only ₹4,999 — Book your date!','Free hair styling and saree draping this month.'],['Haircut + Spa Offer','Haircut + Hair Spa only ₹499','Monday to Friday walk-in offer.'],['Festival Glow Facial','Festival Glow Facial at 50% OFF','Limited period offer. Book on WhatsApp.']],
                'coaching' => [['New Batch Admission','Admissions Open — New Batch Starting Soon','Free demo class for every student.'],['SSC / Banking Course','SSC + Banking Course with Daily Tests','Study material and test series included.'],['Spoken English','Speak English Confidently in 90 Days','Morning and evening batches available.']],
                'real_estate' => [['2BHK Home Offer','2BHK Homes Near You — Site Visit Free','Ready-to-move homes with easy home loan help.'],['Plot Investment','Residential Plots at Launch Price','Clear title plots near main road.'],['Rental Homes','1BHK / 2BHK Homes for Rent','No brokerage options available.']],
                'clinic' => [['Full Body Checkup','Full Body Health Checkup at ₹999','Report on WhatsApp within 24 hours.'],['Dental Cleaning','Teeth Cleaning and Polishing Offer','Painless treatment by experienced dentist.'],['Ayurveda Consultation','Free First Ayurveda Consultation','Natural treatment for joint pain and acidity.']],
                'shop' => [['Big Sale Weekend','Big Sale — Up to 50% OFF This Weekend','New stock arrived. Visit today.'],['Festival Collection','Festival Collection Now in Store','Special prices for families.'],['Home Delivery Offer','Order on WhatsApp, Home Delivery Free','Same-day delivery in your area.']],
                'restaurant' => [['Family Dining Offer','Family Dinner Combo at ₹999','Serves 4 people. Book your table.'],['Birthday Party Booking','Birthday Party Hall + Food Packages','Decoration and cake options available.'],['Lunch Thali','Unlimited Lunch Thali only ₹199','Monday to Saturday, 12 PM to 3 PM.']],
                'gym' => [['Weight Loss Program','Lose Weight with Personal Guidance','Free trial workout for new members.'],['Annual Membership Offer','Annual Gym Membership at Best Price','Trainer and diet plan included.'],['Yoga Batch','Morning Yoga Batch for Beginners','First class free.']],
                'other' => [['Special Local Offer','Special Offer for Local Customers','Chat on WhatsApp to know more.'],['Free Consultation','Free First Consultation — Book Today','Limited slots every day.'],['Festival Offer','Festival Offer — Limited Period','Visit us or chat on WhatsApp.']],
            ];
            foreach ($tpl as $cat => $items) {
                foreach ($items as [$name,$headline,$offer]) {
                    AdTemplate::updateOrCreate(['category'=>$cat,'name'=>$name,'is_system'=>true],[
                        'business_id'=>null,'headline'=>$headline,'offer_text'=>$offer,
                        'image_path'=>'/images/templates/'.$cat.'.svg','emoji'=>'📣',
                        'interests'=>config('adleadflow.categories.'.$cat.'.interests',[]),
                        'questions'=>config('adleadflow.categories.'.$cat.'.questions',[]),
                        'cta'=>'Chat on WhatsApp','is_active'=>true,
                    ]);
                }
            }
            $ads = $salon->campaigns()->orderBy('id')->take(2)->get();
            if ($ads->count()===2 && AbTest::where('business_id',$salon->id)->count()===0) {
                $test = AbTest::create(['business_id'=>$salon->id,'name'=>'Bridal vs Haircut headline test','campaign_a_id'=>$ads[0]->id,'campaign_b_id'=>$ads[1]->id,'status'=>'running','min_leads'=>20,'pause_loser'=>false,'started_at'=>now()->subDays(3),'decision_note'=>'Both ads have enough enquiries. Press Check winner to declare the result.']);
                $ads[0]->update(['ab_test_id'=>$test->id,'variant_label'=>'A']);
                $ads[1]->update(['ab_test_id'=>$test->id,'variant_label'=>'B']);
            }
        }

        // Phase 3: score existing leads + follow-up due times (idempotent).
        if (\Illuminate\Support\Facades\Schema::hasColumn('leads', 'score')) {
            foreach (Lead::where('score', 0)->get() as $lead) {
                [$score, $label] = Lead::computeScore($lead);
                $lead->forceFill(['score' => $score, 'score_label' => $label,
                    'followup_due_at' => $lead->followup_due_at ?: $lead->created_at->copy()->addHours(4)])->saveQuietly();
            }
        }
    }

    /** Split into $parts with realistic day-to-day variation, summing EXACTLY to total. */
    private function split(float|int $total, int $parts): array
    {
        $weights = [0.78, 1.12, 0.92, 1.24, 1.0, 1.16, 0.82];
        $w = array_slice(array_merge($weights, array_fill(0, $parts, 1.0)), 0, $parts);
        $sum = array_sum($w);
        $out = array_map(fn ($x) => (int) floor($total * $x / $sum), $w);
        $rem = (int) $total - array_sum($out);
        for ($i = 0; $rem > 0; $i = ($i + 1) % $parts) { $out[$i]++; $rem--; }
        return $out;
    }
}
