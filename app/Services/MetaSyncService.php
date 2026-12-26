<?php
namespace App\Services;

use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\Lead;
use App\Models\SyncLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaSyncService
{
    public function __construct(private MetaOAuthService $oauth, private WhatsAppService $whatsapp) {}

    private function graph(): string
    {
        return 'https://graph.facebook.com/' . config('adleadflow.meta.graph_version');
    }

    private function log(Business $b, ?Campaign $c, string $type, string $status, string $message, int $records = 0): void
    {
        SyncLog::create(['business_id' => $b->id, 'campaign_id' => $c?->id, 'type' => $type,
            'status' => $status, 'message' => $message, 'records' => $records]);
    }

    /** Resolve interest names -> Meta interest IDs via targeting search. Cached on campaign. */
    public function resolveInterests(Campaign $c): array
    {
        $conn = $c->business->metaConnection;
        if (!$conn?->isLive() || empty($c->interests)) return $c->interest_ids ?? [];
        $resolved = [];
        foreach ($c->interests as $name) {
            $r = Http::withToken($conn->access_token)->timeout(15)->get($this->graph() . '/search', [
                'type' => 'adinterest', 'q' => $name,
            ]);
            $first = $r->successful() ? ($r->json('data.0') ?? null) : null;
            $resolved[] = $first
                ? ['id' => (string) $first['id'], 'name' => $first['name'] ?? $name]
                : ['name' => $name];
        }
        $c->update(['interest_ids' => $resolved]);
        return $resolved;
    }

    /**
     * Sync insights for live campaigns. Idempotent: daily metric rows are
     * upserted by (campaign, date); campaign totals recomputed from metrics.
     */
    public function syncInsights(Business $business, int $days = 7): array
    {
        $conn = $business->metaConnection;
        if (!$conn?->isLive() || config('adleadflow.meta.simulator')) {
            $msg = 'Live Meta connected nahi hai, isliye sync skip hua. Demo data simulator se aata hai.';
            $this->log($business, null, 'insights', 'skipped', $msg);
            return ['status' => 'skipped', 'message' => $msg, 'records' => 0];
        }
        $records = 0; $errors = [];
        foreach ($business->campaigns()->where('mode', 'live')->whereNotNull('meta_ad_id')->get() as $c) {
            try {
                $r = Http::withToken($conn->access_token)->timeout(25)->get(
                    $this->graph() . '/' . $c->meta_ad_id . '/insights',
                    ['fields' => 'impressions,clicks,spend,actions,date_start',
                     'time_increment' => 1,
                     'time_range' => json_encode(['since' => now()->subDays($days - 1)->toDateString(), 'until' => now()->toDateString()])]
                );
                if (!$r->successful()) throw new \RuntimeException($this->oauth->friendlyError($r->json('error')));
                foreach ($r->json('data', []) as $row) {
                    $leads = collect($row['actions'] ?? [])
                        ->filter(fn ($a) => in_array($a['action_type'] ?? '', ['lead', 'onsite_conversion.lead_grouped', 'leadgen_grouped']))
                        ->sum(fn ($a) => (int) ($a['value'] ?? 0));
                    CampaignMetric::updateOrCreate(
                        ['campaign_id' => $c->id, 'metric_date' => $row['date_start']],
                        ['impressions' => (int) ($row['impressions'] ?? 0), 'clicks' => (int) ($row['clicks'] ?? 0),
                         'spend' => (float) ($row['spend'] ?? 0), 'leads' => $leads]
                    );
                    $records++;
                }
                $c->update([
                    'spend' => (float) $c->metrics()->sum('spend'),
                    'impressions' => (int) $c->metrics()->sum('impressions'),
                    'clicks' => (int) $c->metrics()->sum('clicks'),
                    'sync_status' => 'ok', 'sync_error' => null, 'last_synced_at' => now(),
                ]);
                $this->syncCampaignStatus($c);
            } catch (\Throwable $e) {
                $errors[] = $c->headline . ': ' . $e->getMessage();
                $c->update(['sync_status' => 'error', 'sync_error' => $e->getMessage(), 'last_synced_at' => now()]);
            }
        }
        $status = $errors ? 'error' : 'ok';
        $message = $errors ? implode(' | ', $errors) : "Meta se {$records} din ka data sync ho gaya.";
        $conn->update(['last_sync_at' => now(), 'last_sync_status' => $status, 'last_sync_error' => $errors ? $message : null]);
        $this->log($business, null, 'insights', $status, $message, $records);
        return ['status' => $status, 'message' => $message, 'records' => $records];
    }

    public function syncCampaignStatus(Campaign $c): void
    {
        $conn = $c->business->metaConnection;
        if (!$conn?->isLive() || !$c->meta_campaign_id || $c->mode !== 'live') return;
        $r = Http::withToken($conn->access_token)->timeout(15)->get(
            $this->graph() . '/' . $c->meta_campaign_id, ['fields' => 'status,effective_status']
        );
        if ($r->successful()) {
            $metaStatus = $r->json('effective_status') ?: $r->json('status');
            $c->update([
                'meta_status' => $metaStatus,
                'status' => $metaStatus === 'ACTIVE' ? 'active' : ($c->status === 'ended' ? 'ended' : 'paused'),
                'last_synced_at' => now(),
            ]);
        }
    }

    /** Pause/resume + budget update on Meta. Returns friendly error string or null. */
    public function pushStatus(Campaign $c, string $status): ?string
    {
        $conn = $c->business->metaConnection;
        if ($c->mode !== 'live' || !$c->meta_campaign_id || !$conn?->isLive()) return null;
        $r = Http::withToken($conn->access_token)->timeout(15)->post(
            $this->graph() . '/' . $c->meta_campaign_id,
            ['status' => $status === 'active' ? 'ACTIVE' : 'PAUSED']
        );
        if (!$r->successful()) return $this->oauth->friendlyError($r->json('error'));
        $c->update(['meta_status' => $status === 'active' ? 'ACTIVE' : 'PAUSED', 'last_synced_at' => now()]);
        $this->log($c->business, $c, 'status', 'ok', $status === 'active' ? 'Ad Meta par start kiya.' : 'Ad Meta par pause kiya.');
        return null;
    }

    public function pushBudget(Campaign $c, float $dailyBudget): ?string
    {
        $conn = $c->business->metaConnection;
        if ($c->mode !== 'live' || !$c->meta_adset_id || !$conn?->isLive()) return null;
        $r = Http::withToken($conn->access_token)->timeout(15)->post(
            $this->graph() . '/' . $c->meta_adset_id,
            ['daily_budget' => (int) round($dailyBudget * 100)]
        );
        if (!$r->successful()) return $this->oauth->friendlyError($r->json('error'));
        $this->log($c->business, $c, 'budget', 'ok', 'Daily budget Meta par ₹' . number_format($dailyBudget) . ' kiya.');
        return null;
    }

    /** Fetch full lead fields from Graph API (leadgen_id) and store + alert. */
    public function fetchLead(Business $business, ?Campaign $campaign, string $leadgenId): ?Lead
    {
        if (Lead::where('meta_lead_id', $leadgenId)->exists()) return null;
        $conn = $business->metaConnection;
        $token = $conn?->page_access_token ?: $conn?->access_token;
        if (!$token) return null;
        $r = Http::withToken($token)->timeout(20)->get($this->graph() . '/' . $leadgenId, [
            'fields' => 'field_data,created_time,ad_id,campaign_id',
        ]);
        if (!$r->successful()) {
            Log::warning('Meta lead fetch failed', ['leadgen_id' => $leadgenId, 'body' => $r->body()]);
            $this->log($business, $campaign, 'lead_fetch', 'error', $this->oauth->friendlyError($r->json('error')));
            return null;
        }
        $fields = collect($r->json('field_data', []))->mapWithKeys(
            fn ($f) => [strtolower($f['name']) => $f['values'][0] ?? '']
        );
        $lead = Lead::create([
            'business_id' => $business->id, 'campaign_id' => $campaign?->id,
            'name' => $fields['full_name'] ?? $fields['name'] ?? 'New customer',
            'phone' => preg_replace('/\D/', '', $fields['phone_number'] ?? $fields['phone'] ?? ''),
            'city' => $fields['city'] ?? $campaign?->city,
            'answers' => $fields->except(['full_name', 'name', 'phone_number', 'phone', 'city'])
                ->map(fn ($a, $q) => ['question' => ucwords(str_replace('_', ' ', $q)), 'answer' => $a])->values()->all(),
            'status' => 'new', 'source' => 'meta_live', 'meta_lead_id' => $leadgenId,
        ]);
        $campaign?->increment('leads_count');
        $this->whatsapp->alertOwner($lead->load(['business', 'campaign']));
        $this->log($business, $campaign, 'lead_fetch', 'ok', 'Meta se nayi enquiry aayi: ' . $lead->name, 1);
        return $lead;
    }
}
