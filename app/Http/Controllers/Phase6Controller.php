<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Inertia\Inertia;
class Phase6Controller extends Controller {
 public const THEMES=['meta-blue','whatsapp-green','royal-purple','sunset-orange','ocean-teal','rose-pink','charcoal-gold'];
 public function appearance(Request $request){
  return Inertia::render('panel/appearance',['theme'=>$request->user()->theme ?? 'meta-blue','themes'=>self::THEMES]);
 }
 public function saveAppearance(Request $request){
  $data=$request->validate(['theme'=>'required|in:'.implode(',',self::THEMES)]);
  $request->user()->update(['theme'=>$data['theme']]);
  AuditService::log('appearance.changed',null,['theme'=>$data['theme']]);
  return back()->with('success','Appearance updated.');
 }
 public function audit(Request $request){
  abort_unless($request->user()->isSuperadmin(),403);
  $logs=AuditLog::with(['user','business'])->latest()->paginate(20)->withQueryString()
   ->through(fn($l)=>['id'=>$l->id,'action'=>$l->action,'user'=>$l->user?->name,'business'=>$l->business?->name,'subject'=>trim(($l->subject_type??'').' '.($l->subject_id??'')),'meta'=>$l->meta,'ip'=>$l->ip,'created_at'=>$l->created_at->format('d M Y, h:i A')]);
  return Inertia::render('panel/audit',['logs'=>$logs]);
 }
}
