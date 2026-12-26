<?php
namespace App\Services;

use App\Models\Business;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\User;
use App\Models\WhatsAppSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * New-lead WhatsApp alerts.
 * Live path: WhatsApp Business Cloud API template message using the
 * business's own settings (Panel -> WhatsApp Settings) or platform env.
 * Without keys the alert is logged as "simulated" with a wa.me fallback
 * link — never faked as sent. Delivery/read status arrives via
 * POST /webhooks/whatsapp and updates the log.
 */
class WhatsAppService
{
    public function settingsFor(Business $business): ?WhatsAppSetting
    {
        $s = $business->whatsappSetting;
        if ($s?->isLive()) return $s;
        if (config('adleadflow.whatsapp.phone_number_id') && config('adleadflow.whatsapp.access_token')) {
            $env = new WhatsAppSetting([
                'business_id' => $business->id,
                'phone_number_id' => config('adleadflow.whatsapp.phone_number_id'),
                'waba_id' => config('adleadflow.whatsapp.waba_id'),
                'template_name' => config('adleadflow.whatsapp.template_name'),
                'template_language' => config('adleadflow.whatsapp.template_language'),
                'status' => 'connected',
            ]);
            $env->access_token = config('adleadflow.whatsapp.access_token');
            return $env;
        }
        return $s;
    }

    private function normalize(string $number): string
    {
        $to = preg_replace('/\D/', '', $number);
        if (strlen($to) === 10) $to = '91' . $to;
        return $to;
    }

    public function leadMessage(Lead $lead): string
    {
        $answers = collect($lead->answers ?? [])
            ->map(fn ($a) => ($a['question'] ?? '') . ': ' . ($a['answer'] ?? ''))->implode("\n");
        return "🔔 New customer enquiry on AdLeadFlow!\n"
            . "Name: {$lead->name}\nPhone: {$lead->phone}\nCity: " . ($lead->city ?: '-') . "\n"
            . ($lead->campaign ? "Ad: {$lead->campaign->headline}\n" : '')
            . ($answers ? $answers . "\n" : '')
            . "Tap to chat: " . $lead->waLink();
    }

    /** Send one template/text message; returns [status, providerMessageId, error]. */
    public function send(Business $business, string $to, string $message, array $templateParams = []): array
    {
        $settings = $this->settingsFor($business);
        if (!$settings?->isLive()) return ['simulated', null, null];
        $url = 'https://graph.facebook.com/' . config('adleadflow.meta.graph_version')
            . '/' . $settings->phone_number_id . '/messages';
        $payload = $templateParams
            ? ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template',
               'template' => ['name' => $settings->template_name ?: 'new_lead_alert',
                              'language' => ['code' => $settings->template_language ?: 'en'],
                              'components' => [['type' => 'body', 'parameters' =>
                                  collect($templateParams)->map(fn ($p) => ['type' => 'text', 'text' => (string) $p])->values()->all()]]]]
            : ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => $message]];
        try {
            $resp = Http::withToken($settings->access_token)->timeout(10)->post($url, $payload);
            if ($resp->successful()) {
                return ['sent', $resp->json('messages.0.id'), null];
            }
            $err = $resp->json('error.message') ?? 'WhatsApp API error';
            Log::warning('WhatsApp send failed', ['body' => $resp->body()]);
            return ['failed', null, $err];
        } catch (\Throwable $e) {
            Log::warning('WhatsApp send error: ' . $e->getMessage());
            return ['failed', null, $e->getMessage()];
        }
    }

    /** Alert owner (+ assigned staff when lead is assigned). */
    public function sendOwnerMessage(Business $business, string $message, string $kind='owner_alert', ?Lead $lead=null): NotificationLog
    {
        $to = $this->normalize($business->whatsapp_number);
        [$status,$providerId,$error] = $this->send($business,$to,$message);
        return NotificationLog::create(['business_id'=>$business->id,'lead_id'=>$lead?->id,'channel'=>'whatsapp','to_number'=>$to,'message'=>$message,'status'=>$status,'delivery_status'=>$status==='sent'?'sent':$status,'provider_message_id'=>$providerId,'error'=>$error,'wa_link'=>'https://wa.me/'.$to]);
    }

    public function alertOwner(Lead $lead): NotificationLog
    {
        $business = $lead->business;
        if (!empty($lead->is_duplicate)) {
            return NotificationLog::create(['business_id'=>$business->id,'lead_id'=>$lead->id,'channel'=>'whatsapp','to_number'=>$this->normalize($business->whatsapp_number),'message'=>'Duplicate lead skipped: '.$lead->name.' '.$lead->phone,'status'=>'duplicate_skipped','delivery_status'=>'duplicate_skipped','wa_link'=>$lead->waLink()]);
        }
        $message = $this->leadMessage($lead);
        $params = [$lead->name, $lead->phone, $lead->city ?: '-', $lead->campaign?->headline ?? 'AdLeadFlow ad'];

        $to = $this->normalize($business->whatsapp_number);
        [$status, $providerId, $error] = $this->send($business, $to, $message, $params);
        $settings = $this->settingsFor($business);
        $log = NotificationLog::create([
            'business_id' => $business->id, 'lead_id' => $lead->id, 'channel' => 'whatsapp',
            'to_number' => $to, 'message' => $message, 'status' => $status,
            'delivery_status' => $status === 'sent' ? 'sent' : $status,
            'provider_message_id' => $providerId,
            'template_name' => $settings?->isLive() ? $settings->template_name : null,
            'error' => $error, 'wa_link' => $lead->waLink(),
        ]);
        if ($status !== 'failed') $lead->update(['whatsapp_sent_at' => now()]);

        if ($lead->assigned_to && $lead->assignee?->phone) {
            $this->alertStaff($lead, $lead->assignee);
        }
        return $log;
    }

    public function alertStaff(Lead $lead, User $staff): ?NotificationLog
    {
        if (!$staff->phone) return null;
        $business = $lead->business;
        $message = "📋 Lead assigned to you ({$staff->name})\n" . $this->leadMessage($lead);
        $to = $this->normalize($staff->phone);
        [$status, $providerId, $error] = $this->send($business, $to, $message,
            [$lead->name, $lead->phone, $lead->city ?: '-', $lead->campaign?->headline ?? 'AdLeadFlow ad']);
        return NotificationLog::create([
            'business_id' => $business->id, 'lead_id' => $lead->id, 'channel' => 'whatsapp',
            'to_number' => $to, 'message' => $message, 'status' => $status,
            'delivery_status' => $status === 'sent' ? 'sent' : $status,
            'provider_message_id' => $providerId, 'error' => $error, 'wa_link' => $lead->waLink(),
        ]);
    }

    /** Test send from WhatsApp settings page. */
    public function testSend(Business $business, string $toNumber): array
    {
        $to = $this->normalize($toNumber);
        $message = '✅ AdLeadFlow test message. WhatsApp alerts is number par aayenge.';
        [$status, $providerId, $error] = $this->send($business, $to, $message,
            ['Test Customer', '9999999999', $business->city, 'Test Ad']);
        NotificationLog::create([
            'business_id' => $business->id, 'lead_id' => null, 'channel' => 'whatsapp',
            'to_number' => $to, 'message' => $message, 'status' => $status,
            'delivery_status' => $status === 'sent' ? 'sent' : $status,
            'provider_message_id' => $providerId, 'error' => $error,
            'wa_link' => 'https://wa.me/' . $to,
        ]);
        return ['status' => $status, 'error' => $error];
    }

    /** WhatsApp status webhook: sent/delivered/read/failed by provider message id. */
    public function handleStatusWebhook(array $payload): int
    {
        $updated = 0;
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $s) {
                    $log = NotificationLog::where('provider_message_id', $s['id'] ?? '')->first();
                    if (!$log) continue;
                    $status = $s['status'] ?? null;
                    $log->delivery_status = $status;
                    if ($status === 'delivered') $log->delivered_at = now();
                    if ($status === 'read') { $log->read_at = now(); $log->delivered_at = $log->delivered_at ?: now(); }
                    if ($status === 'failed') {
                        $log->status = 'failed';
                        $log->error = $s['errors'][0]['title'] ?? $s['errors'][0]['message'] ?? 'Delivery failed';
                    }
                    $log->save();
                    $updated++;
                }
            }
        }
        return $updated;
    }
}
