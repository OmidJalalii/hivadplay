<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class EnsureActive {
    public function handle(Request $r,Closure $next){
        if(!$r->user()?->active){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return response()->json(['message'=>'دسترسی حساب غیرفعال است.','csrf_token'=>csrf_token()],403);}
        return $next($r);
    }
}
