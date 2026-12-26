<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdTemplate extends Model {
 protected $fillable=['business_id','category','name','headline','offer_text','image_path','gradient','emoji','interests','questions','cta','is_system','is_active'];
 protected function casts(): array { return ['interests'=>'array','questions'=>'array','is_system'=>'boolean','is_active'=>'boolean']; }
 public function business(){ return $this->belongsTo(Business::class); }
}
