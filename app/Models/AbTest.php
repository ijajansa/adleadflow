<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AbTest extends Model {
 protected $fillable=['business_id','name','campaign_a_id','campaign_b_id','winner_campaign_id','status','min_leads','pause_loser','decision_note','started_at','ended_at'];
 protected function casts(): array { return ['pause_loser'=>'boolean','started_at'=>'datetime','ended_at'=>'datetime']; }
 public function business(){ return $this->belongsTo(Business::class); }
 public function campaignA(){ return $this->belongsTo(Campaign::class,'campaign_a_id'); }
 public function campaignB(){ return $this->belongsTo(Campaign::class,'campaign_b_id'); }
 public function winner(){ return $this->belongsTo(Campaign::class,'winner_campaign_id'); }
}
