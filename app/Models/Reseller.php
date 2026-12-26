<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Reseller extends Model {
 protected $fillable=['name','email','phone','code','commission_percent','status','payout_method','payout_details'];
 protected function casts(): array { return ['commission_percent'=>'decimal:2']; }
 public function businesses(){ return $this->hasMany(Business::class); }
 public function users(){ return $this->hasMany(User::class); }
 public function earnings(){ return $this->hasMany(ResellerEarning::class); }
 public function payouts(){ return $this->hasMany(ResellerPayout::class); }
 public function pendingBalance(): float { return (float)$this->earnings()->where('status','pending')->sum('commission_amount'); }
}
