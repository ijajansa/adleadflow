<?php
use App\Models\Business;
use App\Services\InsightService;
use App\Services\SimulatorService;
use Illuminate\Support\Facades\Schedule;

// Daily 09:00: simulate delivery for simulator campaigns + automation checks.
Schedule::call(function () {
    foreach (Business::where('status', 'active')->get() as $business) {
        foreach ($business->campaigns()->where('status', 'active')->where('mode', 'simulator')->get() as $campaign) {
            app(SimulatorService::class)->simulateDay($campaign);
        }
        app(InsightService::class)->runChecks($business);
    }
})->dailyAt('09:00')->name('adleadflow-daily')->withoutOverlapping();

// Phase 2: live Meta insights sync + wallet auto-debit (idempotent, safe to re-run).
Schedule::command('adleadflow:sync')->dailyAt('09:30')->withoutOverlapping();
Schedule::command('adleadflow:wallet-debit')->dailyAt('21:00')->withoutOverlapping();
Schedule::command('adleadflow:token-check')->dailyAt('10:00')->withoutOverlapping();

Schedule::command('adleadflow:automations')->hourly()->withoutOverlapping();
Schedule::command('adleadflow:automations --weekly')->weeklyOn(1,'09:00')->withoutOverlapping();
Schedule::command('adleadflow:ab-tests')->dailyAt('10:30')->withoutOverlapping();
Schedule::command('adleadflow:backup')->dailyAt('02:00')->withoutOverlapping();
