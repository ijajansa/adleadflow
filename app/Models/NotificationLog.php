<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationLog extends Model {
    protected $fillable=['business_id','lead_id','channel','to_number','message','status','wa_link','provider_message_id','delivery_status','template_name','error','delivered_at','read_at'];
    protected function casts(): array { return ['delivered_at'=>'datetime','read_at'=>'datetime']; }
    public function lead(){ return $this->belongsTo(Lead::class); }
}
