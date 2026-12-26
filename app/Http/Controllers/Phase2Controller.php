<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CurrentBusiness;
use App\Models\Lead;
use App\Models\MetaConnection;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Services\MetaOAuthService;
use App\Services\MetaSyncService;
use App\Services\RazorpayService;
use App\Services\WalletService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class Phase2Controller extends Controller
{
    use CurrentBusiness;

    // ---------- Language ----------
    public function setLanguage(Request $request)
    {
        $data = $request->validate(['locale' => 'required|in:en,hi,mr,ta,te,kn']);
        $request->user()->update(['locale' => $data['locale']]);
        $request->session()->put('locale', $data['locale']);
        return back()->with('success', 'Language updated.');
    }

    // ---------- Meta OAuth ----------
    public function oauthStart(Request $request, MetaOAuthService $oauth)
    {
        $business = $this->business($request);
        if (!$oauth->configured()) {
            return back()->with('error', 'Meta app abhi set nahi hai. Admin ko META_APP_ID aur META_APP_SECRET .env me daalna hoga. Tab tak demo mode use karo.');
        }
        $state = Str::random(40);
        $request->session()->put('meta_oauth_state', $state);
        $request->session()->put('meta_oauth_business_id', $business->id);
        return redirect()->away($oauth->dialogUrl($state));
    }

    public function oauthCallback(Request $request, MetaOAuthService $oauth)
    {
        if ($request->query('error')) {
            return redirect('/meta-connect')->with('error', 'Facebook login cancel ho gaya. Dobara try karo.');
        }
        $state = $request->query('state');
        if (!$state || !hash_equals((string) $request->session()->get('meta_oauth_state'), (string) $state)) {
            return redirect('/meta-connect')->with('error', 'Security check fail hua (state mismatch). Connect Facebook se dobara start karo.');
        }
        $businessId = $request->session()->pull('meta_oauth_business_id');
        $request->session()->forget('meta_oauth_state');
        $business = $this->business($request);
        if ($businessId && (int) $businessId !== $business->id && !$request->user()->isSuperadmin()) {
            return redirect('/meta-connect')->with('error', 'Business match nahi hua. Dobara try karo.');
        }
        $code = $request->query('code');
        if (!$code) return redirect('/meta-connect')->with('error', 'Facebook se code nahi mila. Dobara try karo.');
        try {
            $conn = $oauth->handleCallback($business, $code);
        } catch (\Throwable $e) {
            return redirect('/meta-connect')->with('error', $e->getMessage());
        }
        return redirect('/meta-connect')->with('success',
            'Facebook connect ho gaya' . ($conn->meta_user_name ? ' (' . $conn->meta_user_name . ')' : '')
            . '! Ab Page aur ad account select karke save karo.');
    }

    public function selectMetaAssets(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'page_id' => 'nullable|string|max:60',
            'ad_account_id' => 'nullable|string|max:60',
            'instagram_id' => 'nullable|string|max:60',
            'mode' => 'nullable|in:own,agency',
        ]);
        $conn = $business->metaConnection ?? MetaConnection::create(['business_id' => $business->id]);
        if (!empty($data['page_id'])) {
            $page = collect($conn->available_pages ?? [])->firstWhere('id', $data['page_id']);
            $conn->page_id = $data['page_id'];
            $conn->page_name = $page['name'] ?? $conn->page_name;
            if (!empty($page['access_token'])) $conn->page_access_token = $page['access_token'];
            $ig = collect($conn->available_instagram ?? [])->firstWhere('page_id', $data['page_id']);
            if ($ig) { $conn->instagram_id = $ig['id']; $conn->instagram_username = $ig['username'] ?? $conn->instagram_username; }
        }
        if (!empty($data['ad_account_id'])) $conn->ad_account_id = $data['ad_account_id'];
        if (!empty($data['instagram_id'])) {
            $ig = collect($conn->available_instagram ?? [])->firstWhere('id', $data['instagram_id']);
            $conn->instagram_id = $data['instagram_id'];
            if ($ig) $conn->instagram_username = $ig['username'] ?? $conn->instagram_username;
        }
        if (!empty($data['mode'])) $conn->mode = $data['mode'];
        if ($conn->access_token && $conn->ad_account_id) $conn->status = 'connected';
        $conn->save();
        return back()->with('success', 'Page aur ad account select ho gaya.');
    }

    public function disconnectMeta(Request $request, MetaOAuthService $oauth)
    {
        $oauth->disconnect($this->business($request));
        return back()->with('success', 'Facebook disconnect ho gaya. Ads demo mode me chalenge jab tak dobara connect nahi karte.');
    }

    public function syncNow(Request $request, MetaSyncService $sync, WalletService $wallet)
    {
        $business = $this->business($request);
        $result = $sync->syncInsights($business);
        $debit = $wallet->debitDailySpend($business);
        $msg = $result['message'] . ' Wallet se ₹' . number_format($debit['debited']) . ' kata, balance ₹' . number_format($debit['balance']) . '.';
        return back()->with($result['status'] === 'error' ? 'error' : 'success', $msg);
    }

    // ---------- App review checklist (superadmin) ----------
    public function appReview(Request $request)
    {
        $items = [
            ['key' => 'business_verified', 'label' => 'Meta Business verification complete', 'hint' => 'Business Settings → Security Centre'],
            ['key' => 'app_created', 'label' => 'Meta developer app created (Business type)', 'hint' => 'developers.facebook.com → My Apps'],
            ['key' => 'oauth_redirect', 'label' => 'OAuth redirect URI added', 'hint' => url('/meta-connect/oauth/callback')],
            ['key' => 'privacy_url', 'label' => 'Privacy policy URL live', 'hint' => url('/privacy')],
            ['key' => 'ads_management', 'label' => 'ads_management permission approved', 'hint' => 'App Review with screencast of campaign wizard'],
            ['key' => 'leads_retrieval', 'label' => 'leads_retrieval permission approved', 'hint' => 'Screencast of leads inbox + WhatsApp alert'],
            ['key' => 'pages_manage_ads', 'label' => 'pages_manage_ads permission approved', 'hint' => 'Needed for lead forms on Page'],
            ['key' => 'webhook_leadgen', 'label' => 'Lead Ads webhook subscribed (leadgen)', 'hint' => url('/webhooks/meta-leads')],
            ['key' => 'whatsapp_template', 'label' => 'WhatsApp template new_lead_alert approved', 'hint' => 'WhatsApp Manager → Message templates'],
            ['key' => 'whatsapp_webhook', 'label' => 'WhatsApp status webhook subscribed', 'hint' => url('/webhooks/whatsapp')],
            ['key' => 'razorpay_live', 'label' => 'Razorpay live keys + webhook set', 'hint' => url('/webhooks/razorpay')],
            ['key' => 'simulator_off', 'label' => 'META_SIMULATOR=false in production .env', 'hint' => 'Only after all above are green'],
        ];
        $saved = PlatformSetting::getValue('app_review_checklist', []);
        foreach ($items as &$i) $i['done'] = (bool) ($saved[$i['key']] ?? false);
        return Inertia::render('panel/app-review', [
            'items' => $items,
            'env_status' => [
                'meta_app' => (bool) (config('adleadflow.meta.app_id') && config('adleadflow.meta.app_secret')),
                'simulator' => (bool) config('adleadflow.meta.simulator'),
                'whatsapp' => (bool) (config('adleadflow.whatsapp.phone_number_id') && config('adleadflow.whatsapp.access_token')),
                'razorpay' => (bool) (config('adleadflow.razorpay.key') && config('adleadflow.razorpay.secret')),
            ],
            'scopes' => config('adleadflow.meta.scopes'),
            'sync_logs' => SyncLog::latest()->limit(15)->get()
                ->map(fn ($l) => ['id' => $l->id, 'type' => $l->type, 'status' => $l->status,
                    'message' => $l->message, 'records' => $l->records,
                    'business' => $l->business?->name, 'created_at' => $l->created_at->format('d M, h:i A')]),
        ]);
    }

    public function saveAppReview(Request $request)
    {
        $data = $request->validate(['items' => 'required|array', 'items.*' => 'boolean']);
        PlatformSetting::putValue('app_review_checklist', $data['items']);
        return back()->with('success', 'App review checklist save ho gayi.');
    }

    // ---------- WhatsApp settings ----------
    public function whatsappSettings(Request $request, WhatsAppService $wa)
    {
        $business = $this->business($request);
        $s = $business->whatsappSetting;
        return Inertia::render('panel/whatsapp-settings', [
            'settings' => [
                'phone_number_id' => $s?->phone_number_id, 'waba_id' => $s?->waba_id,
                'display_phone' => $s?->display_phone, 'verified_name' => $s?->verified_name,
                'template_name' => $s?->template_name ?? config('adleadflow.whatsapp.template_name'),
                'template_language' => $s?->template_language ?? 'en',
                'status' => $s?->status ?? 'not_configured', 'has_token' => (bool) $s?->access_token,
                'last_error' => $s?->last_error, 'last_test_at' => $s?->last_test_at?->format('d M, h:i A'),
            ],
            'platform_ready' => (bool) (config('adleadflow.whatsapp.phone_number_id') && config('adleadflow.whatsapp.access_token')),
            'webhook_url' => url('/webhooks/whatsapp'),
            'logs' => \App\Models\NotificationLog::where('business_id', $business->id)->latest()->limit(12)->get()
                ->map(fn ($n) => ['id' => $n->id, 'to' => $n->to_number, 'status' => $n->status,
                    'delivery_status' => $n->delivery_status, 'error' => $n->error,
                    'created_at' => $n->created_at->format('d M, h:i A')]),
        ]);
    }

    public function saveWhatsappSettings(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'phone_number_id' => 'nullable|string|max:40', 'waba_id' => 'nullable|string|max:40',
            'display_phone' => 'nullable|string|max:25', 'verified_name' => 'nullable|string|max:120',
            'access_token' => 'nullable|string|max:500',
            'template_name' => 'required|string|max:80', 'template_language' => 'required|string|max:10',
        ]);
        $s = $business->whatsappSetting ?? new WhatsAppSetting(['business_id' => $business->id]);
        $s->fill(collect($data)->except('access_token')->all());
        if (!empty($data['access_token'])) $s->access_token = $data['access_token'];
        $s->status = $s->isLive() ? 'connected' : 'not_configured';
        $s->save();
        return back()->with('success', $s->isLive()
            ? 'WhatsApp settings save ho gayi. Ab test message bhej kar check karo.'
            : 'Settings save ho gayi. Phone Number ID + token daalte hi live alert chalega, tab tak wa.me fallback hai.');
    }

    public function testWhatsapp(Request $request, WhatsAppService $wa)
    {
        $business = $this->business($request);
        $data = $request->validate(['to_number' => 'required|string|regex:/^[6-9]\d{9}$/']);
        $result = $wa->testSend($business, $data['to_number']);
        $s = $business->whatsappSetting;
        if ($s) $s->update(['last_test_at' => now(), 'last_error' => $result['error'],
            'status' => $result['status'] === 'sent' ? 'connected' : $s->status]);
        $msg = match ($result['status']) {
            'sent' => 'Test WhatsApp bhej diya! Phone check karo.',
            'failed' => 'Test message fail hua: ' . ($result['error'] ?? 'unknown') . ' Template approve hai ya nahi check karo.',
            default => 'Demo mode: message log ho gaya, real WhatsApp nahi gaya kyunki Cloud API keys set nahi hain.',
        };
        return back()->with($result['status'] === 'failed' ? 'error' : 'success', $msg);
    }

    // ---------- Lead assignment ----------
    public function assignLead(Request $request, Lead $lead, WhatsAppService $wa)
    {
        $business = $this->business($request);
        abort_unless($lead->business_id === $business->id, 404);
        $data = $request->validate(['assigned_to' => 'nullable|integer']);
        $staff = null;
        if (!empty($data['assigned_to'])) {
            $staff = User::where('business_id', $business->id)->find($data['assigned_to']);
            abort_unless($staff, 422, 'Ye staff is business ka nahi hai.');
        }
        $lead->update(['assigned_to' => $staff?->id, 'assigned_at' => $staff ? now() : null]);
        if ($staff) $wa->alertStaff($lead->load(['business', 'campaign', 'assignee']), $staff);
        return back()->with('success', $staff ? "Lead {$staff->name} ko assign ho gaya, WhatsApp alert bhej diya." : 'Lead assignment hata diya.');
    }

    // ---------- Razorpay checkout ----------
    public function createRazorpayOrder(Request $request, RazorpayService $rzp)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'purpose' => 'required|in:plan,wallet', 'plan_slug' => 'nullable|exists:plans,slug',
            'amount' => 'nullable|numeric|min:100|max:100000',
        ]);
        if ($data['purpose'] === 'plan') {
            $plan = \App\Models\Plan::where('slug', $data['plan_slug'])->firstOrFail();
            $amount = (float) $plan->price_monthly;
        } else {
            $amount = (float) $data['amount'];
        }
        $payment = Payment::create([
            'business_id' => $business->id, 'purpose' => $data['purpose'],
            'plan_slug' => $data['plan_slug'] ?? null, 'amount' => $amount,
            'gateway' => $rzp->configured() ? 'razorpay' : 'test', 'status' => 'pending',
        ]);
        try {
            $order = $rzp->createOrder($payment);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed']);
            return response()->json(['error' => $e->getMessage()], 422);
        }
        $payment->update(['razorpay_order_id' => $order['order_id']]);
        return response()->json([
            'mode' => $order['mode'], 'order_id' => $order['order_id'],
            'payment_id' => $payment->id, 'amount' => $amount,
            'key' => config('adleadflow.razorpay.key'),
            'business_name' => $business->name,
        ]);
    }

    public function verifyRazorpay(Request $request, RazorpayService $rzp)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'payment_id' => 'required|integer', 'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'nullable|string', 'razorpay_signature' => 'nullable|string',
        ]);
        $payment = Payment::where('business_id', $business->id)->findOrFail($data['payment_id']);
        abort_unless($payment->razorpay_order_id === $data['razorpay_order_id'], 422, 'Order match nahi hua.');
        if ($rzp->configured()) {
            abort_unless($rzp->verifyCheckoutSignature($data['razorpay_order_id'],
                (string) $data['razorpay_payment_id'], (string) $data['razorpay_signature']),
                422, 'Payment signature galat hai.');
        }
        $rzp->complete($payment, $data['razorpay_payment_id'] ?? null);
        return back()->with('success', $payment->purpose === 'plan'
            ? 'Payment ho gaya! Plan 1 month ke liye active hai. GST invoice Billing me hai.'
            : 'Wallet recharge ho gaya! GST invoice Billing me hai.');
    }

    public function invoice(Request $request, Payment $payment)
    {
        $business = $this->business($request);
        abort_unless($payment->business_id === $business->id, 404);
        abort_unless($payment->status === 'paid' && $payment->invoice_number, 404, 'Invoice abhi ready nahi hai.');
        return Inertia::render('panel/invoice', [
            'payment' => [
                'id' => $payment->id, 'invoice_number' => $payment->invoice_number,
                'purpose' => $payment->purpose, 'plan_slug' => $payment->plan_slug,
                'amount' => (float) $payment->amount, 'taxable_amount' => (float) $payment->taxable_amount,
                'gst_amount' => (float) $payment->gst_amount, 'gateway' => $payment->gateway,
                'issued_at' => $payment->invoice_issued_at?->format('d M Y'),
            ],
            'seller' => config('adleadflow.seller'),
            'buyer' => ['name' => $business->name, 'city' => $business->city, 'gstin' => $business->gstin],
            'gst_rate' => config('adleadflow.gst_rate'),
        ]);
    }

    public function updateBillingProfile(Request $request)
    {
        $business = $this->business($request);
        $data = $request->validate([
            'gstin' => 'nullable|string|max:20',
            'low_balance_threshold' => 'required|numeric|min:0|max:100000',
        ]);
        $business->update($data);
        return back()->with('success', 'Billing settings save ho gayi. Wallet is balance se kam hote hi ads pause ho jayenge.');
    }
}
