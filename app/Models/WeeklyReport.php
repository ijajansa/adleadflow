<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WeeklyReport extends Model {
 protected $fillable=['business_id','week_start','week_end','payload','whatsapp_status','email_status','sent_at'];
 protected function casts(): array { return ['payload'=>'array','week_start'=>'date','week_end'=>'date','sent_at'=>'datetime']; }
 public function business(){ return $this->belongsTo(Business::class); }
}
