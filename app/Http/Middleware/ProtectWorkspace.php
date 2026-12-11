<?php
namespace App\Http\Middleware;
use App\Services\ReleaseReadiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectWorkspace {
 public function handle(Request $request,Closure $next):Response {
  // Fail closed outside the deliberately isolated local/test environment.
  if(!app()->environment(['local','testing'])&&!app(ReleaseReadiness::class)->enabled()){
   $response=response()->json(['message'=>'سامانه هنوز برای انتشار فعال نشده است.'],503);
  }elseif(app()->environment('local')&&config('hivad.demo_mode')&&!in_array($request->server('REMOTE_ADDR'),['127.0.0.1','::1','::ffff:127.0.0.1'],true)){
   $response=response()->json(['message'=>'نسخه آزمایشی تنها از همین رایانه قابل استفاده است.'],403);
  }else{$response=$next($request);}
  $response->headers->set('X-Content-Type-Options','nosniff');
  $response->headers->set('X-Frame-Options','DENY');
  $response->headers->set('Referrer-Policy','no-referrer');
  $response->headers->set('Permissions-Policy','camera=(), microphone=(), geolocation=()');
  // Limit embedding, plugin content and form destinations without blocking
  // the approved HTTPS media or WebSocket endpoints used by the app.
  $response->headers->set('Content-Security-Policy',"frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");
  $response->headers->set('Cache-Control','private, no-store');
  if(app()->environment('production')&&$request->isSecure())$response->headers->set('Strict-Transport-Security','max-age=31536000');
  return $response;
 }
}
