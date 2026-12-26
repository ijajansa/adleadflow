<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MetaConnection extends Model {
    protected $fillable=['business_id','mode','page_id','page_name','instagram_username','instagram_id','ad_account_id','access_token','page_access_token','status','connected_at','meta_user_id','meta_user_name','scopes','available_pages','available_ad_accounts','available_instagram','token_expires_at','last_sync_at','last_sync_status','last_sync_error'];
    protected $hidden=['access_token','page_access_token'];
    protected function casts(): array { return ['access_token'=>'encrypted','page_access_token'=>'encrypted','connected_at'=>'datetime','token_expires_at'=>'datetime','last_sync_at'=>'datetime','scopes'=>'array','available_pages'=>'array','available_ad_accounts'=>'array','available_instagram'=>'array']; }
    public function business(){ return $this->belongsTo(Business::class); }
    public function isLive(): bool { return $this->status==='connected' && $this->ad_account_id && $this->access_token; }
}
