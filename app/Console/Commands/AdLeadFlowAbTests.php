<?php
namespace App\Console\Commands;
use App\Services\AbTestService;
use Illuminate\Console\Command;
class AdLeadFlowAbTests extends Command {
 protected $signature='adleadflow:ab-tests';
 protected $description='Declare A/B test winners when enough enquiries are collected';
 public function handle(AbTestService $s): int { $n=$s->evaluateAll(); $this->info("A/B tests completed: {$n}"); return self::SUCCESS; }
}
