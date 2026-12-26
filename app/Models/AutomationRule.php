<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationRule extends Model {
    protected $fillable=['business_id','name','type','threshold','action_value','enabled','last_run_at','auto_apply','cooldown_hours','last_auto_applied_at'];
    protected function casts(): array { return ['enabled'=>'boolean','last_run_at'=>'datetime','auto_apply'=>'boolean','last_auto_applied_at'=>'datetime','threshold'=>'decimal:2','action_value'=>'decimal:2']; }
}
