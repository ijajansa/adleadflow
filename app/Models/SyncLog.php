<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SyncLog extends Model {
    protected $fillable=['business_id','campaign_id','type','status','message','records'];
    public function business(){ return $this->belongsTo(Business::class); }
    public function campaign(){ return $this->belongsTo(Campaign::class); }
}
