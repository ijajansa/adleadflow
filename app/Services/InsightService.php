<?php
namespace App\Services;

use App\Models\AutomationSuggestion;
use App\Models\Business;
use App\Models\Campaign;

/**
 * Plain-language automation: which ad is winning, which is weak, what to do.
 * Rules only CREATE suggestions — owner approves before anything changes.
 */
class InsightService
{
    /** Campaigns with enough data, sorted best CPL first. */
    public function ranked(Business $business)
    {
        return $business->campaigns()->where('leads_count', '>', 0)->get()
            ->sortBy(fn (Campaign $c) => $c->cpl() ?? PHP_FLOAT_MAX)->values();
    }

    public function summary(Business $business): array
    {
        $ranked = $this->ranked($business);
        $totalSpend = (float) $business->campaigns()->sum('spend');
        $totalLeads = (int) $business->campaigns()->sum('leads_count');
        return [
            'best' => $ranked->first(),
            'weakest' => $ranked->count() > 1 ? $ranked->last() : null,
            'ranked' => $ranked,
            'total_spend' => $totalSpend,
            'total_leads' => $totalLeads,
            'avg_cpl' => $totalLeads > 0 ? round($totalSpend / $totalLeads, 2) : null,
        ];
    }

    /** Run rules + insight checks; creates pending suggestions (deduped). Returns created count. */
    public function runChecks(Business $business): int
    {
        $created = 0;
        $summary = $this->summary($business);
        $best = $summary['best']; $weakest = $summary['weakest']; $avg = $summary['avg_cpl'];
        $rules = $business->id ? \App\Models\AutomationRule::where('business_id', $business->id)->where('enabled', true)->get() : collect();

        $add = function (Campaign $c, string $type, string $title, string $message, array $action) use ($business, &$created) {
            $exists = AutomationSuggestion::where('business_id', $business->id)
                ->where('campaign_id', $c->id)->where('type', $type)->where('status', 'pending')->exists();
            if ($exists) return;
            AutomationSuggestion::create([
                'business_id' => $business->id, 'campaign_id' => $c->id, 'type' => $type,
                'title' => $title, 'message' => $message, 'action' => $action, 'status' => 'pending',
            ]);
            $created++;
        };

        if ($best && $best->status === 'active') {
            $add($best, 'scale_winner',
                "🏆 \"{$best->headline}\" is your best ad",
                "One customer costs only ₹" . number_format($best->cpl()) . " in this ad — cheapest of all your ads. Increase its daily budget by 20% (₹" . number_format($best->daily_budget) . " → ₹" . number_format(round($best->daily_budget * 1.2)) . ") to get more customers like these.",
                ['kind' => 'scale_budget', 'percent' => 20]);
        }
        if ($weakest && $avg && $weakest->cpl() > $avg * 1.6 && $weakest->status === 'active') {
            $add($weakest, 'pause_weak',
                "⚠️ \"{$weakest->headline}\" is costing too much",
                "One customer costs ₹" . number_format($weakest->cpl()) . " here, much more than your average ₹" . number_format($avg) . ". Pause this ad and give that money to your best ad, or change its photo and headline first.",
                ['kind' => 'pause']);
            $add($weakest, 'change_creative',
                "🖼️ Try a new photo for \"{$weakest->headline}\"",
                "People are seeing this ad but not enquiring. A bright, clear photo of your shop/work and a simple offer line (like \"50% OFF this week\") usually works better.",
                ['kind' => 'advice']);
            if ($weakest->radius_km < 15) {
                $add($weakest, 'widen_area',
                    "📍 Show \"{$weakest->headline}\" to a bigger area",
                    "Your area is only {$weakest->radius_km} km around {$weakest->city}. Try 15–20 km so more people see it.",
                    ['kind' => 'widen_area', 'radius_km' => 20]);
            }
        }
        foreach ($rules as $rule) {
            $rule->update(['last_run_at' => now()]);
            foreach ($summary['ranked'] as $c) {
                if ($rule->type === 'pause_high_cpl' && $c->status === 'active' && $c->cpl() > (float) $rule->threshold) {
                    $add($c, 'rule_pause_' . $rule->id,
                        "🤖 Rule: \"{$c->headline}\" crossed your limit",
                        "Cost per customer is ₹" . number_format($c->cpl()) . ", above your limit of ₹" . number_format($rule->threshold) . ". Approve to pause this ad.",
                        ['kind' => 'pause']);
                }
                if ($rule->type === 'scale_winner' && $best && $c->id === $best->id && $c->status === 'active') {
                    $add($c, 'rule_scale_' . $rule->id,
                        "🤖 Rule: grow your best ad \"{$c->headline}\"",
                        "This is your cheapest ad at ₹" . number_format($c->cpl()) . " per customer. Approve to increase daily budget by " . (int) $rule->action_value . "%.",
                        ['kind' => 'scale_budget', 'percent' => (float) $rule->action_value]);
                }
            }
        }
        return $created;
    }

    /** Apply an approved suggestion. */
    public function apply(AutomationSuggestion $s): void
    {
        $c = $s->campaign;
        if ($c) {
            $kind = $s->action['kind'] ?? 'advice';
            if ($kind === 'pause') { $c->update(['status' => 'paused']); app(MetaSyncService::class)->pushStatus($c, 'paused'); }
            if ($kind === 'scale_budget') {
                $pct = (float) ($s->action['percent'] ?? 20);
                $daily = round((float) $c->daily_budget * (1 + $pct / 100));
                $c->update(['daily_budget' => $daily, 'total_budget' => $daily * $c->days]);
                app(MetaSyncService::class)->pushBudget($c, $daily);
            }
            if ($kind === 'widen_area') $c->update(['radius_km' => (int) ($s->action['radius_km'] ?? 20)]);
        }
        $s->update(['status' => 'applied']);
    }
}
