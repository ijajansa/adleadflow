<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Campaign extends Model {
    protected $fillable=['business_id','created_by','name','headline','offer_text','media_path','media_type','city','pincode','radius_km','age_min','age_max','gender','interests','daily_budget','days','total_budget','est_leads_min','est_leads_max','whatsapp_number','questions','status','mode','meta_campaign_id','meta_adset_id','meta_ad_id','spend','impressions','clicks','leads_count','launched_at','interest_ids','meta_status','sync_status','sync_error','last_synced_at','template_id','ab_test_id','variant_label'];
    protected function casts(): array { return ['interests'=>'array','questions'=>'array','daily_budget'=>'decimal:2','total_budget'=>'decimal:2','spend'=>'decimal:2','launched_at'=>'datetime','interest_ids'=>'array','last_synced_at'=>'datetime']; }
    public function business(){ return $this->belongsTo(Business::class); }
    public function leads(){ return $this->hasMany(Lead::class); }
    public function metrics(){ return $this->hasMany(CampaignMetric::class); }
    public function cpl(): ?float { return $this->leads_count>0 ? round((float)$this->spend/$this->leads_count,2) : null; }
    public function ctr(): ?float { return $this->impressions>0 ? round($this->clicks/$this->impressions*100,2) : null; }
}
