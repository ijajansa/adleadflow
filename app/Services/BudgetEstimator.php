<?php
namespace App\Services;

class BudgetEstimator
{
    /** Estimated lead range for a category + total budget, using typical tier-2/3 CPL bands. */
    public static function estimate(string $category, float $dailyBudget, int $days): array
    {
        $cfg = config("adleadflow.categories.$category") ?? config('adleadflow.categories.other');
        $total = round($dailyBudget * $days, 2);
        return [
            'total_budget' => $total,
            'cpl_min' => $cfg['cpl_min'],
            'cpl_max' => $cfg['cpl_max'],
            'est_leads_min' => max(1, (int) floor($total / $cfg['cpl_max'])),
            'est_leads_max' => max(1, (int) ceil($total / $cfg['cpl_min'])),
        ];
    }
}
