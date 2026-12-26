<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model {
    protected $fillable=['business_id','purpose','plan_slug','amount','gateway','gateway_ref','status','razorpay_order_id','razorpay_payment_id','invoice_number','taxable_amount','gst_amount','invoice_issued_at','meta'];
    protected function casts(): array { return ['amount'=>'decimal:2','taxable_amount'=>'decimal:2','gst_amount'=>'decimal:2','invoice_issued_at'=>'datetime','meta'=>'array']; }
    public function business(){ return $this->belongsTo(Business::class); }
    protected static function booted(): void {
        static::saved(function(Payment $payment){
            if($payment->status==='paid'){ try{ app(\App\Services\ResellerService::class)->accrue($payment); }catch(\Throwable $e){} }
        });
    }
}
