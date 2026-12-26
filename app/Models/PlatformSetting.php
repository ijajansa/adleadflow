<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PlatformSetting extends Model {
    protected $fillable=['key','value'];
    protected function casts(): array { return ['value'=>'array']; }
    public static function getValue(string $key, $default=null){ return static::where('key',$key)->first()?->value ?? $default; }
    public static function putValue(string $key, $value): void { static::updateOrCreate(['key'=>$key],['value'=>$value]); }
}
