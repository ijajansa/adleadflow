<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WalletTransaction extends Model {
    protected $fillable=['business_id','type','amount','balance_after','reason','reference'];
    protected function casts(): array { return ['amount'=>'decimal:2','balance_after'=>'decimal:2']; }
}
