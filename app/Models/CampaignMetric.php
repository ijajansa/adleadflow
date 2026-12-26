<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CampaignMetric extends Model {
    protected $fillable=['campaign_id','metric_date','impressions','clicks','spend','leads','wallet_debit_amount','wallet_debited_at'];
    protected function casts(): array { return ['metric_date'=>'date','spend'=>'decimal:2','wallet_debit_amount'=>'decimal:2','wallet_debited_at'=>'datetime']; }
    public function campaign(){ return $this->belongsTo(Campaign::class); }
}
