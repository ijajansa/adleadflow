<?php
namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\Lead;

/**
 * Realistic simulator used until Meta app review / keys are live.
 * Generates leads + daily metrics that always reconcile with campaign totals.
 */
class SimulatorService
{
    public const FIRST = ['Priya','Rahul','Sneha','Amit','Kavita','Rohit','Pooja','Vikash','Anjali','Suraj','Neha','Arjun','Divya','Manoj','Ritu','Karan','Shreya','Deepak','Meena','Sanjay','Aarti','Nikhil','Farhan','Imran','Geeta','Rajesh','Simran','Aditya','Kajal','Harsh'];
    public const LAST = ['Sharma','Verma','Patel','Gupta','Yadav','Singh','Kumar','Mishra','Tiwari','Chauhan','Rathore','Jain','Agarwal','Khan','Ansari','Dubey','Pandey','Sahu','Mehta','Choudhary'];
    public const ANSWERS = ['Yes, please call me','This week','Weekend is best','Morning time','Evening time','Please share price','I want full details','Tomorrow'];

    public function __construct(private WhatsAppService $whatsapp) {}

    /** Create $count fictional leads for a campaign and alert owner on WhatsApp (logged). */
    public function generateLeads(Campaign $campaign, int $count, bool $alert = true): array
    {
        $leads = [];
        for ($i = 0; $i < $count; $i++) {
            $name = self::FIRST[array_rand(self::FIRST)] . ' ' . self::LAST[array_rand(self::LAST)];
            $answers = collect($campaign->questions ?? [])->map(fn ($q) => [
                'question' => $q, 'answer' => self::ANSWERS[array_rand(self::ANSWERS)],
            ])->all();
            $lead = Lead::create([
                'business_id' => $campaign->business_id, 'campaign_id' => $campaign->id,
                'name' => $name, 'phone' => '9' . str_pad((string) random_int(100000000, 899999999), 9, '0', STR_PAD_LEFT),
                'city' => $campaign->city, 'answers' => $answers,
                'status' => 'new', 'source' => 'simulator',
            ]);
            if ($alert) $this->whatsapp->alertOwner($lead->load(['business', 'campaign']));
            $leads[] = $lead;
        }
        $campaign->increment('leads_count', $count);
        return $leads;
    }

    /**
     * Simulate one day of delivery for an active campaign: spend up to the
     * daily budget, impressions/clicks from CTR, leads from category CPL band.
     * Metrics row + campaign totals + lead rows all move together.
     */
    public function simulateDay(Campaign $campaign, ?string $date = null): CampaignMetric
    {
        $date = $date ?: now()->toDateString();
        $cfg = config('adleadflow.categories.' . $campaign->business->category) ?? config('adleadflow.categories.other');
        $spend = round(min((float) $campaign->daily_budget, (float) $campaign->total_budget - (float) $campaign->spend), 2);
        if ($spend <= 0) $spend = 0;
        $cpl = random_int($cfg['cpl_min'], $cfg['cpl_max']);
        $leadCount = $spend > 0 ? max(0, (int) round($spend / $cpl)) : 0;
        $clicks = $leadCount * random_int(3, 6) + random_int(0, 9);
        $impressions = $clicks * random_int(35, 70);

        $metric = CampaignMetric::updateOrCreate(
            ['campaign_id' => $campaign->id, 'metric_date' => $date],
            ['impressions' => $impressions, 'clicks' => $clicks, 'spend' => $spend, 'leads' => $leadCount]
        );
        $campaign->update([
            'spend' => (float) $campaign->spend + $spend,
            'impressions' => $campaign->impressions + $impressions,
            'clicks' => $campaign->clicks + $clicks,
        ]);
        if ($leadCount > 0) $this->generateLeads($campaign->fresh(), $leadCount);
        return $metric;
    }
}
