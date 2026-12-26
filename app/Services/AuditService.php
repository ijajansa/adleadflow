<?php
namespace App\Services;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Schema;
class AuditService {
 public static function log(string $action, $subject=null, array $meta=[]): void {
  try{
   if(!Schema::hasTable('audit_logs')) return;
   AuditLog::create(['user_id'=>auth()->id(),'business_id'=>auth()->user()?->business_id ?? (is_object($subject)?($subject->business_id??null):null),
    'action'=>$action,'subject_type'=>is_object($subject)?class_basename($subject):null,'subject_id'=>is_object($subject)?($subject->id??null):null,
    'meta'=>$meta,'ip'=>request()?->ip()]);
  }catch(\Throwable $e){}
 }
}
