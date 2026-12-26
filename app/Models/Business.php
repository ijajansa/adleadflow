<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Business extends Model {
    protected $fillable=['name','category','city','whatsapp_number','plan_slug','trial_ends_at','plan_expires_at','wallet_balance','status','gstin','low_balance_threshold','wallet_low_alerted_at','auto_apply_enabled','weekly_report_enabled','followup_reminders_enabled','followup_after_hours','reseller_id','commission_percent'];
    protected function casts(): array { return ['trial_ends_at'=>'datetime','plan_expires_at'=>'datetime','wallet_balance'=>'decimal:2','low_balance_threshold'=>'decimal:2','wallet_low_alerted_at'=>'datetime','auto_apply_enabled'=>'boolean','weekly_report_enabled'=>'boolean','followup_reminders_enabled'=>'boolean','commission_percent'=>'decimal:2']; }
    public function users(){ return $this->hasMany(User::class); }
    public function reseller(){ return $this->belongsTo(Reseller::class); }
    public function owner(){ return $this->hasOne(User::class)->where('role','owner'); }
    public function campaigns(){ return $this->hasMany(Campaign::class); }
    public function leads(){ return $this->hasMany(Lead::class); }
    public function metaConnection(){ return $this->hasOne(MetaConnection::class); }
    public function whatsappSetting(){ return $this->hasOne(WhatsAppSetting::class); }
    public function plan(){ return Plan::where('slug',$this->plan_slug)->first(); }
    public function categoryLabel(): string { return config('adleadflow.categories.'.$this->category.'.label',$this->category); }
    public function planActive(): bool {
        if($this->plan_slug==='trial') return $this->trial_ends_at && $this->trial_ends_at->isFuture();
        return $this->plan_expires_at && $this->plan_expires_at->isFuture();
    }
}
