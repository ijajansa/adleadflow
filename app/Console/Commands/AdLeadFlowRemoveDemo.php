<?php
namespace App\Console\Commands;
use App\Models\Business;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Console\Command;
class AdLeadFlowRemoveDemo extends Command {
 protected $signature='adleadflow:remove-demo {--force : Actually delete demo data}';
 protected $description='Remove seeded demo businesses/users/reseller (dry-run by default)';
 public function handle(): int {
  $demoBusinesses=Business::whereIn('name',['Glow Studio Salon','Success Point Coaching','City Care Clinic'])->get();
  $demoUsers=User::where('email','like','%@adleadflow.test')->get();
  $demoResellers=Reseller::where('code','SATNA20')->get();
  $this->info("Demo businesses: {$demoBusinesses->count()}, demo users: {$demoUsers->count()}, demo resellers: {$demoResellers->count()}");
  if(!$this->option('force')){ $this->warn('Dry run only. Re-run with --force to delete.'); return self::SUCCESS; }
  $realAdmin=User::where('role','superadmin')->where('email','not like','%@adleadflow.test')->exists();
  if(!$realAdmin){ $this->error('Refusing: create a real superadmin (non-test email) first, so you do not lock yourself out.'); return self::FAILURE; }
  foreach($demoBusinesses as $b) $b->delete();
  User::where('email','like','%@adleadflow.test')->delete();
  foreach($demoResellers as $r) $r->delete();
  $this->info('Demo data removed.');
  return self::SUCCESS;
 }
}
