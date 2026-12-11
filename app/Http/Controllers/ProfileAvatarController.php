<?php
namespace App\Http\Controllers;
use App\Models\{User,AuditLog};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
class ProfileAvatarController {
 public function store(Request $r){
  $d=$r->validate(['image'=>'required|file|image|mimes:jpg,jpeg|max:1024|dimensions:width=512,height=512']);
  $path='avatars/'.Str::uuid().'.jpg';$disk=Storage::disk('local');
  if(!$disk->putFileAs('avatars',$d['image'],basename($path)))abort(500,'ذخیره تصویر ممکن نیست.');
  try{[$user,$old]=DB::transaction(function()use($r,$path){$u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();$old=$u->avatar_path;$u->forceFill(['avatar_path'=>$path])->save();AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'profile.avatar_updated']);return [$u,$old];});}catch(\Throwable $e){$disk->delete($path);throw $e;}
  if($old)$disk->delete($old);return response()->json(['user'=>$user->publicData()]);
 }
 public function destroy(Request $r){
  [$user,$old]=DB::transaction(function()use($r){$u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();$old=$u->avatar_path;$u->forceFill(['avatar_path'=>null])->save();if($old)AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'profile.avatar_removed']);return [$u,$old];});
  if($old)Storage::disk('local')->delete($old);return response()->json(['user'=>$user->publicData()]);
 }
 public function show(Request $r,User $user){
  abort_unless($r->user()->id===$user->id||$r->user()->isAdmin(),403);
  $disk=Storage::disk('local');abort_unless($user->avatar_path&&$disk->exists($user->avatar_path),404);
  return response()->file($disk->path($user->avatar_path),['Content-Type'=>'image/jpeg','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
 }
}
