<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ResellerEarning extends Model {
 protected $fillable=['reseller_id','business_id','payment_id','base_amount','commission_percent','commission_amount','status','paid_at'];
 protected function casts(): array { return ['base_amount'=>'decimal:2','commission_percent'=>'decimal:2','commission_amount'=>'decimal:2','paid_at'=>'datetime']; }
 public function reseller(){ return $this->belongsTo(Reseller::class); }
 public function business(){ return $this->belongsTo(Business::class); }
 public function payment(){ return $this->belongsTo(Payment::class); }
}
