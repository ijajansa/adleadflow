<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WhatsAppSetting extends Model {
    protected $table = 'whatsapp_settings';
    protected $fillable=['business_id','phone_number_id','waba_id','display_phone','verified_name','access_token','template_name','template_language','status','last_error','last_test_at'];
    protected $hidden=['access_token'];
    protected function casts(): array { return ['access_token'=>'encrypted','last_test_at'=>'datetime']; }
    public function business(){ return $this->belongsTo(Business::class); }
    public function isLive(): bool { return (bool)($this->phone_number_id && $this->access_token); }
}
