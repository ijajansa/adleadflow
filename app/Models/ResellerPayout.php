<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ResellerPayout extends Model {
 protected $fillable=['reseller_id','amount','method','reference','status','paid_at'];
 protected function casts(): array { return ['amount'=>'decimal:2','paid_at'=>'datetime']; }
 public function reseller(){ return $this->belongsTo(Reseller::class); }
}
