<?php
namespace App\Console\Commands;
use App\Models\Business;
use App\Services\AutomationEngine;
use Illuminate\Console\Command;
class AdLeadFlowAutomations extends Command {
 protected $signature='adleadflow:automations {--weekly : Also send weekly reports}';
 protected $description='Auto-apply rules, follow-up reminders and weekly reports (dedupe safe)';
 public function handle(AutomationEngine $engine): int {
  $applied=0; $created=0;
  foreach(Business::where('status','active')->get() as $b){ $r=$engine->run($b); $created+=$r['suggestions_created']; $applied+=$r['auto_applied']; }
  $reminders=$engine->followupReminders();
  $weekly=$this->option('weekly') ? $engine->weeklyReports() : 0;
  $this->info("Suggestions created: {$created}; auto-applied: {$applied}; follow-up reminders: {$reminders}; weekly reports: {$weekly}");
  return self::SUCCESS;
 }
}
