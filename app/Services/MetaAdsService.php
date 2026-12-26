<?php
namespace App\Services;

use App\Models\Campaign;
use App\Models\MetaConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Meta Marketing API service layer.
 *
 * Payload builders produce the exact Graph API structures for
 * Campaign -> AdSet (targeting + budget) -> AdCreative -> Ad.
 * Launch runs LIVE only when the business has a connected ad account + token
 * and META_SIMULATOR=false; otherwise it runs in honest simulator mode and
 * returns sim_* ids. Live mode needs Meta app review (ads_management +
 * leads_retrieval) — see README.
 */
class MetaAdsService
{
    public function campaignPayload(Campaign $c): array
    {
        return [
            'name' => $c->name,
            'objective' => 'OUTCOME_LEADS',
            'status' => 'PAUSED', // created paused, activated after review
            'special_ad_categories' => [],
            'buying_type' => 'AUCTION',
        ];
    }

    public function adSetPayload(Campaign $c, string $metaCampaignId): array
    {
        $targeting = [
            'age_min' => $c->age_min,
            'age_max' => $c->age_max,
            'geo_locations' => [
                'custom_locations' => [[
                    'address_string' => trim($c->city . ' ' . ($c->pincode ?? '')),
                    'radius' => $c->radius_km,
                    'distance_unit' => 'kilometer',
                ]],
                'location_types' => ['home', 'recent'],
            ],
            'targeting_automation' => ['advantage_audience' => 0],
        ];
        if ($c->gender === 'female') $targeting['genders'] = [2];
        if ($c->gender === 'male') $targeting['genders'] = [1];
        if (!empty($c->interest_ids)) {
            // Resolved Meta interest IDs (phase 2 targeting search).
            $targeting['flexible_spec'] = [['interests' => collect($c->interest_ids)
                ->map(fn ($i) => array_filter(['id' => $i['id'] ?? null, 'name' => $i['name'] ?? null]))
                ->values()->all()]];
        } elseif (!empty($c->interests)) {
            $targeting['flexible_spec'] = [['interests' => collect($c->interests)
                ->map(fn ($i) => ['name' => $i])->values()->all()]];
        }
        return [
            'name' => $c->name . ' — ' . $c->city . ' ' . $c->radius_km . 'km',
            'campaign_id' => $metaCampaignId,
            'daily_budget' => (int) round($c->daily_budget * 100), // paise
            'billing_event' => 'IMPRESSIONS',
            'optimization_goal' => 'LEAD_GENERATION',
            'bid_strategy' => 'LOWEST_COST_WITHOUT_CAP',
            'destination_type' => 'ON_AD', // instant lead form
            'targeting' => $targeting,
            'status' => 'PAUSED',
        ];
    }

    public function leadFormPayload(Campaign $c): array
    {
        $questions = collect($c->questions ?? [])->map(fn ($q) => [
            'type' => 'CUSTOM', 'key' => Str::slug($q, '_'), 'label' => $q,
        ])->all();
        return [
            'name' => $c->name . ' lead form',
            'questions' => array_merge([
                ['type' => 'FULL_NAME'], ['type' => 'PHONE'], ['type' => 'CITY'],
            ], $questions),
            'privacy_policy' => ['url' => url('/privacy')],
            'follow_up_action_url' => 'https://wa.me/91' . preg_replace('/\D/', '', $c->whatsapp_number),
        ];
    }

    public function adCreativePayload(Campaign $c, ?MetaConnection $conn, string $leadFormId): array
    {
        return [
            'name' => $c->headline,
            'object_story_spec' => [
                'page_id' => $conn?->page_id,
                'instagram_actor_id' => $conn?->instagram_username,
                'link_data' => [
                    'message' => trim($c->headline . "\n" . ($c->offer_text ?? '')),
                    'name' => $c->headline,
                    'call_to_action' => [
                        'type' => 'WHATSAPP_MESSAGE',
                        'value' => ['lead_gen_form_id' => $leadFormId],
                    ],
                ],
            ],
        ];
    }

    /**
     * Launch on Meta (live) or in simulator. Returns ids + mode actually used.
     */
    public function launch(Campaign $c): array
    {
        $conn = $c->business->metaConnection;
        $live = $conn && $conn->isLive() && !config('adleadflow.meta.simulator');

        if (!$live) {
            return [
                'mode' => 'simulator',
                'meta_campaign_id' => 'sim_camp_' . Str::lower(Str::random(10)),
                'meta_adset_id' => 'sim_adset_' . Str::lower(Str::random(10)),
                'meta_ad_id' => 'sim_ad_' . Str::lower(Str::random(10)),
            ];
        }

        $base = 'https://graph.facebook.com/' . config('adleadflow.meta.graph_version');
        $act = 'act_' . preg_replace('/\D/', '', $conn->mode === 'agency'
            ? (config('adleadflow.meta.agency_ad_account_id') ?: $conn->ad_account_id)
            : $conn->ad_account_id);
        $token = $conn->access_token;

        $post = function (string $path, array $payload) use ($base, $token) {
            $resp = Http::withToken($token)->timeout(30)->post("$base/$path", $payload);
            if (!$resp->successful()) {
                Log::error('Meta API error', ['path' => $path, 'body' => $resp->body()]);
                throw new \RuntimeException('Meta rejected the ad: ' . ($resp->json('error.message') ?? 'unknown error'));
            }
            return $resp->json('id');
        };

        try { app(MetaSyncService::class)->resolveInterests($c); $c->refresh(); } catch (\Throwable $e) { Log::warning('Interest resolve failed: '.$e->getMessage()); }
        $campaignId = $post("$act/campaigns", $this->campaignPayload($c));
        $adsetId = $post("$act/adsets", $this->adSetPayload($c, $campaignId));
        $formId = $post(($conn->page_id) . '/leadgen_forms', $this->leadFormPayload($c));
        $creativeId = $post("$act/adcreatives", $this->adCreativePayload($c, $conn, $formId));
        $adId = $post("$act/ads", [
            'name' => $c->headline, 'adset_id' => $adsetId,
            'creative' => ['creative_id' => $creativeId], 'status' => 'ACTIVE',
        ]);
        // Activate campaign + adset after everything is created.
        Http::withToken($token)->post("$base/$campaignId", ['status' => 'ACTIVE']);
        Http::withToken($token)->post("$base/$adsetId", ['status' => 'ACTIVE']);

        return ['mode' => 'live', 'meta_campaign_id' => $campaignId, 'meta_adset_id' => $adsetId, 'meta_ad_id' => $adId];
    }

    public function setStatus(Campaign $c, string $status): void
    {
        if ($c->mode !== 'live' || !$c->meta_campaign_id) return;
        $conn = $c->business->metaConnection;
        if (!$conn?->isLive()) return;
        Http::withToken($conn->access_token)->timeout(15)->post(
            'https://graph.facebook.com/' . config('adleadflow.meta.graph_version') . '/' . $c->meta_campaign_id,
            ['status' => $status === 'active' ? 'ACTIVE' : 'PAUSED']
        );
    }
}
