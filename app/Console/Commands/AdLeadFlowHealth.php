<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AdLeadFlowHealth extends Command {
 protected $signature='adleadflow:health';
 protected $description='Check database, storage and integration configuration (no secrets shown)';
 public function handle(): int {
  $ok=true;
  try{ DB::select('select 1'); $this->info('Database: OK ('.config('database.default').')'); }catch(\Throwable $e){ $ok=false; $this->error('Database: FAILED'); }
  foreach(['businesses','campaigns','leads','ad_templates','ab_tests','resellers','audit_logs'] as $t){
   $exists=Schema::hasTable($t); $this->line("Table {$t}: ".($exists?'OK':'MISSING')); if(!$exists)$ok=false;
  }
  $writable=is_writable(storage_path('app')); $this->line('Storage writable: '.($writable?'OK':'NO')); if(!$writable)$ok=false;
  $this->line('Meta simulator: '.(config('adleadflow.meta.simulator')?'ON (demo)':'OFF (live)'));
  $this->line('Meta app configured: '.(config('adleadflow.meta.app_id')?'yes':'no'));
  $this->line('WhatsApp Cloud API configured: '.(config('adleadflow.whatsapp.phone_number_id')?'yes':'no'));
  $this->line('Razorpay configured: '.(config('adleadflow.razorpay.key')?'yes ('.(str_starts_with((string)config('adleadflow.razorpay.key'),'rzp_test_')?'test':'live').')':'no'));
  $this->line('Businesses: '.\App\Models\Business::count().' · Campaigns: '.\App\Models\Campaign::count().' · Leads: '.\App\Models\Lead::count());
  $this->info($ok?'Health: OK':'Health: PROBLEMS FOUND');
  return $ok?self::SUCCESS:self::FAILURE;
 }
}
