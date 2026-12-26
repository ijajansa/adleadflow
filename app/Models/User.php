<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
    use Notifiable, \Illuminate\Database\Eloquent\Factories\HasFactory;
    protected $fillable=['business_id','name','email','phone','role','password','locale','reseller_id','theme'];
    protected $hidden=['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed']; }
    public function business(){ return $this->belongsTo(Business::class); }
    public function reseller(){ return $this->belongsTo(Reseller::class); }
    public function isSuperadmin(): bool { return $this->role==='superadmin'; }
}
