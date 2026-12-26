<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Plan extends Model {
    protected $fillable=['slug','name','price_monthly','max_active_campaigns','max_leads_month','features','is_active'];
    protected function casts(): array { return ['features'=>'array','price_monthly'=>'decimal:2','is_active'=>'boolean']; }
}
