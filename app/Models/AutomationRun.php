<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationRun extends Model {
 protected $fillable=['business_id','kind','dedupe_key','payload','ran_at'];
 protected function casts(): array { return ['payload'=>'array','ran_at'=>'datetime']; }
 public function business(){ return $this->belongsTo(Business::class); }
}
