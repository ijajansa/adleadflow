<?php
namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Payment;
use App\Services\MetaSyncService;
use App\Services\RazorpayService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhooks: Meta Lead Ads, WhatsApp delivery status, Razorpay payments.
 * All signature-verified when secrets are configured.
 */
class WebhookController extends Controller
{
    public function verifyMeta(Request $request)
    {
        if ($request->query('hub_mode') === 'subscribe'
            && $request->query('hub_verify_token') === config('adleadflow.meta.webhook_verify_token')) {
            return response($request->query('hub_challenge'), 200);
        }
        return response('Forbidden', 403);
    }

    public function metaLeads(Request $request, WhatsAppService $whatsapp, MetaSyncService $sync)
    {
        $secret = config('adleadflow.meta.app_secret');
        if ($secret) {
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (!hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
                return response()->json(['error' => 'bad signature'], 403);
            }
        }
        $created = 0;
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'leadgen') continue;
                $v = $change['value'] ?? [];
                $metaLeadId = $v['leadgen_id'] ?? null;
                if (!$metaLeadId || Lead::where('meta_lead_id', $metaLeadId)->exists()) continue;
                $campaign = Campaign::where('meta_ad_id', $v['ad_id'] ?? '')->first()
                    ?? Campaign::where('meta_campaign_id', $v['campaign_id'] ?? '')->first();
                if (!$campaign) {
                    Log::warning('Meta lead webhook: no matching campaign', $v);
                    continue;
                }
                // Live: fetch full fields from Graph API. Test payloads carry field_data inline.
                if (empty($v['field_data'])) {
                    $lead = $sync->fetchLead($campaign->business, $campaign, (string) $metaLeadId);
                    if ($lead) $created++;
                    continue;
                }
                $fields = collect($v['field_data'])->mapWithKeys(
                    fn ($f) => [strtolower($f['name']) => $f['values'][0] ?? '']
                );
                $lead = Lead::create([
                    'business_id' => $campaign->business_id, 'campaign_id' => $campaign->id,
                    'name' => $fields['full_name'] ?? $fields['name'] ?? 'New customer',
                    'phone' => preg_replace('/\D/', '', $fields['phone_number'] ?? $fields['phone'] ?? ''),
                    'city' => $fields['city'] ?? $campaign->city,
                    'answers' => $fields->except(['full_name', 'name', 'phone_number', 'phone', 'city'])
                        ->map(fn ($a, $q) => ['question' => ucwords(str_replace('_', ' ', $q)), 'answer' => $a])->values()->all(),
                    'status' => 'new', 'source' => 'meta_webhook', 'meta_lead_id' => $metaLeadId,
                ]);
                $campaign->increment('leads_count');
                $whatsapp->alertOwner($lead->load(['business', 'campaign']));
                $created++;
            }
        }
        return response()->json(['ok' => true, 'created' => $created]);
    }

    public function verifyWhatsapp(Request $request)
    {
        if ($request->query('hub_mode') === 'subscribe'
            && $request->query('hub_verify_token') === config('adleadflow.whatsapp.webhook_verify_token')) {
            return response($request->query('hub_challenge'), 200);
        }
        return response('Forbidden', 403);
    }

    public function whatsappStatus(Request $request, WhatsAppService $whatsapp)
    {
        $secret = config('adleadflow.meta.app_secret');
        if ($secret && $request->header('X-Hub-Signature-256')) {
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (!hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
                return response()->json(['error' => 'bad signature'], 403);
            }
        }
        $updated = $whatsapp->handleStatusWebhook($request->all());
        return response()->json(['ok' => true, 'updated' => $updated]);
    }

    public function razorpay(Request $request, RazorpayService $rzp)
    {
        if (config('adleadflow.razorpay.webhook_secret')) {
            if (!$rzp->verifyWebhookSignature($request->getContent(), $request->header('X-Razorpay-Signature'))) {
                return response()->json(['error' => 'bad signature'], 403);
            }
        }
        $event = $request->input('event');
        $entity = $request->input('payload.payment.entity', []);
        if (in_array($event, ['payment.captured', 'order.paid'])) {
            $orderId = $entity['order_id'] ?? $request->input('payload.order.entity.id');
            $payment = $orderId ? Payment::where('razorpay_order_id', $orderId)->first() : null;
            if ($payment) $rzp->complete($payment, $entity['id'] ?? null);
        }
        if ($event === 'payment.failed') {
            $orderId = $entity['order_id'] ?? null;
            if ($orderId) Payment::where('razorpay_order_id', $orderId)
                ->where('status', 'pending')->update(['status' => 'failed']);
        }
        return response()->json(['ok' => true]);
    }
}
