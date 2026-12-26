<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
class AdLeadFlowBackup extends Command {
 protected $signature='adleadflow:backup {--keep=7}';
 protected $description='Back up the database (SQLite copy or MySQL dump when mysqldump is available)';
 public function handle(): int {
  $dir=storage_path('app/backups'); File::ensureDirectoryExists($dir);
  $stamp=now()->format('Ymd-His'); $driver=config('database.default');
  if($driver==='sqlite'){
   $db=config('database.connections.sqlite.database');
   if($db===':memory:' || !file_exists($db)){ $this->warn('SQLite database file not found; nothing to back up.'); return self::SUCCESS; }
   $target="$dir/adleadflow-$stamp.sqlite"; File::copy($db,$target);
  } else {
   $c=config('database.connections.'.$driver); $target="$dir/adleadflow-$stamp.sql";
   $cmd=sprintf('mysqldump --host=%s --port=%s --user=%s %s > %s 2>/dev/null',
    escapeshellarg($c['host']??'127.0.0.1'),escapeshellarg((string)($c['port']??3306)),escapeshellarg($c['username']??'root'),
    escapeshellarg($c['database']??'adleadflow'),escapeshellarg($target));
   // Password via env to avoid exposing it in the process list.
   putenv('MYSQL_PWD='.($c['password']??'')); exec($cmd,$out,$code); putenv('MYSQL_PWD');
   if($code!==0 || !file_exists($target) || filesize($target)===0){ @unlink($target); $this->error('mysqldump failed. Check database credentials and that mysqldump is installed.'); return self::FAILURE; }
  }
  $files=collect(File::files($dir))->sortByDesc(fn($f)=>$f->getMTime())->values();
  foreach($files->slice(max(1,(int)$this->option('keep'))) as $old) File::delete($old->getPathname());
  $this->info('Backup created: '.$target);
  return self::SUCCESS;
 }
}
