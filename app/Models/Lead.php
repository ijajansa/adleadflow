<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Lead extends Model {
    protected $fillable=['business_id','campaign_id','name','phone','city','answers','status','source','meta_lead_id','whatsapp_sent_at','assigned_to','assigned_at','score','score_label','duplicate_of_id','is_duplicate','followup_due_at','followup_reminded_at','last_contacted_at'];
    protected function casts(): array { return ['answers'=>'array','whatsapp_sent_at'=>'datetime','assigned_at'=>'datetime','is_duplicate'=>'boolean','followup_due_at'=>'datetime','followup_reminded_at'=>'datetime','last_contacted_at'=>'datetime']; }
    protected static function booted(): void {
        static::creating(function (Lead $lead) {
            $phone = preg_replace('/\D/', '', (string) $lead->phone);
            if (strlen($phone) > 10) $phone = substr($phone, -10);
            $lead->phone = $phone;
            if ($lead->business_id && $phone && \Illuminate\Support\Facades\Schema::hasColumn('leads','is_duplicate')) {
                $original = static::where('business_id', $lead->business_id)->where('phone', $phone)
                    ->where('is_duplicate', false)->where('created_at', '>=', now()->subDays(30))
                    ->orderBy('id')->first();
                if ($original) { $lead->is_duplicate = true; $lead->duplicate_of_id = $original->id; }
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('leads','score')) {
                [$score, $label] = static::computeScore($lead);
                if (!$lead->score) $lead->score = $score;
                $lead->score_label = $label;
            }
            if (!$lead->followup_due_at && \Illuminate\Support\Facades\Schema::hasColumn('leads','followup_due_at')) {
                $hours = 4;
                try { $hours = (int) (\App\Models\Business::find($lead->business_id)?->followup_after_hours ?? 4); } catch (\Throwable $e) {}
                $lead->followup_due_at = now()->addHours(max(1, $hours));
            }
        });
    }
    public static function computeScore(Lead $lead): array {
        $score = 20;
        if (preg_match('/^[6-9]\d{9}$/', preg_replace('/\D/','',(string)$lead->phone))) $score += 20;
        $answers = collect($lead->answers ?? [])->filter(fn($a)=>filled($a['answer'] ?? null))->count();
        $score += min(25, $answers * 12);
        if (filled($lead->city)) $score += 10;
        if (filled($lead->name) && strtolower($lead->name) !== 'new customer') $score += 10;
        $campaign = $lead->campaign_id ? Campaign::find($lead->campaign_id) : null;
        if ($campaign && $campaign->cpl() !== null && $campaign->cpl() <= 80) $score += 15;
        elseif ($campaign) $score += 5;
        if (!empty($lead->is_duplicate)) $score = min($score, 35);
        $score = max(0, min(100, $score));
        return [$score, $score >= 75 ? 'hot' : ($score >= 50 ? 'warm' : 'cold')];
    }
    public function duplicateOf(){ return $this->belongsTo(Lead::class,'duplicate_of_id'); }
    public function business(){ return $this->belongsTo(Business::class); }
    public function campaign(){ return $this->belongsTo(Campaign::class); }
    public function assignee(){ return $this->belongsTo(User::class,'assigned_to'); }
    public function waLink(): string {
        $msg="Namaste {$this->name}, thank you for your enquiry".($this->campaign?(' about '.$this->campaign->headline):'').". How can we help you?";
        return 'https://wa.me/91'.preg_replace('/\D/','',$this->phone).'?text='.urlencode($msg);
    }
}
