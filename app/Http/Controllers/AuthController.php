<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\OtpSender;
use App\Support\IranianMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController {
    public function requestCode(Request $r,OtpSender $sender){
        $r->validate(['mobile'=>'required|string|max:32']);
        $mobile=IranianMobile::normalize($r->input('mobile'));
        if(!preg_match('/^09[0-9]{9}$/D',$mobile))return response()->json(['message'=>'شماره موبایل معتبر نیست.'],422);
        if($r->user())return response()->json(['message'=>'ابتدا از حساب فعلی خارج شوید.'],409);
        $ip='otp-send-ip:'.$r->ip();$key='otp-send-mobile:'.$mobile;
        if(RateLimiter::tooManyAttempts($ip,15)||RateLimiter::tooManyAttempts($key,1))return response()->json(['message'=>'لطفاً کمی صبر کنید.'],429);
        RateLimiter::hit($ip,60);RateLimiter::hit($key,60);
        $u=User::where('mobile',$mobile)->where('active',true)->first();
        if(!$u)return response()->json(['message'=>'ارسال کد برای این شماره امکان‌پذیر نیست. با مدیریت تماس بگیرید.'],422);
        try{$code=$sender->issue($mobile);}catch(\RuntimeException){return response()->json(['message'=>'سرویس پیامک در دسترس نیست.'],503);}
        $r->session()->put('hivad_otp',['user_id'=>$u->id,'mobile'=>$mobile,'hash'=>Hash::make($code),'expires_at'=>now()->timestamp+180,'attempts'=>0]);
        return response()->json(['mobile'=>$mobile,'expires_in'=>180,'resend_in'=>60,'demo'=>$sender->demo()]);
    }
    public function verify(Request $r){
        $r->validate(['code'=>'required|string|max:12']);
        if($r->user())return response()->json(['message'=>'قبلاً وارد شده‌اید.'],409);
        $otp=$r->session()->get('hivad_otp');$code=IranianMobile::digits(trim($r->input('code')));
        $ip='otp-verify-ip:'.$r->ip();
        if(RateLimiter::tooManyAttempts($ip,30))return response()->json(['message'=>'تعداد تلاش‌ها بیش از حد مجاز است.'],429);
        RateLimiter::hit($ip,300);
        if(!$otp||$otp['expires_at']<=now()->timestamp||$otp['attempts']>=5){$r->session()->forget('hivad_otp');return response()->json(['message'=>'کد منقضی شده است؛ کد جدید درخواست کنید.'],422);}
        $key='otp-verify-mobile:'.$otp['mobile'];
        if(RateLimiter::tooManyAttempts($key,10))return response()->json(['message'=>'تعداد تلاش‌ها بیش از حد مجاز است.'],429);
        RateLimiter::hit($key,300);$otp['attempts']++;$r->session()->put('hivad_otp',$otp);
        if(!preg_match('/^[0-9]{5}$/D',$code)||!Hash::check($code,$otp['hash'])){
            if($otp['attempts']>=5)$r->session()->forget('hivad_otp');
            return response()->json(['message'=>'کد تأیید صحیح نیست.'],422);
        }
        $u=User::whereKey($otp['user_id'])->where('mobile',$otp['mobile'])->where('active',true)->first();
        $r->session()->forget('hivad_otp');
        if(!$u)return response()->json(['message'=>'دسترسی حساب تأیید نشد.'],403);
        Auth::login($u);$r->session()->regenerate();$u->update(['last_login_at'=>now()]);RateLimiter::clear($key);
        AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'auth.login']);
        return response()->json(['user'=>$u->fresh()->publicData(),'csrf_token'=>csrf_token()]);
    }
    public function me(Request $r){return response()->json(['user'=>$r->user()->publicData(),'csrf_token'=>csrf_token()]);}
    public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return response()->json(['csrf_token'=>csrf_token()]);}
}
