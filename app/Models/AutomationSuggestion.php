<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationSuggestion extends Model {
    protected $fillable=['business_id','campaign_id','type','title','message','action','status'];
    protected function casts(): array { return ['action'=>'array']; }
    public function campaign(){ return $this->belongsTo(Campaign::class); }
}
