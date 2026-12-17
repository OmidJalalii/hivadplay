<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\OtpSender;
use App\Support\IranianMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController {
    private function retry(string $message,int $seconds,string $scope,int $status=429){
        $seconds=max(1,$seconds);
        return response()->json(['message'=>$message,'retry_after'=>$seconds,'retry_scope'=>$scope],$status,['Retry-After'=>(string)$seconds]);
    }

    public function requestCode(Request $r,OtpSender $sender){
        $r->validate(['mobile'=>'required|string|max:32']);
        $mobile=IranianMobile::normalize($r->input('mobile'));
        if(!preg_match('/^09[0-9]{9}$/D',$mobile))return response()->json(['message'=>'شماره موبایل معتبر نیست.'],422);
        if($r->user())return response()->json(['message'=>'ابتدا از حساب فعلی خارج شوید.'],409);
        $ip='otp-send-ip:'.$r->ip();$key='otp-send-mobile:'.$mobile;
        $lock=Cache::lock('otp-send-lock:'.$mobile,20);
        if(!$lock->get())return $this->retry('درخواست قبلی این شماره در حال پردازش است.',5,'mobile');
        try{
            $mobileWait=RateLimiter::tooManyAttempts($key,1)?max(1,RateLimiter::availableIn($key)):0;
            $networkWait=RateLimiter::tooManyAttempts($ip,15)?max(1,RateLimiter::availableIn($ip)):0;
            $otp=$r->session()->get('hivad_otp');
            $remaining=(int)($otp['expires_at']??0)-now()->timestamp;
            if(max($mobileWait,$networkWait)>0&&($otp['mobile']??null)===$mobile&&$remaining>0&&$otp['attempts']<5){
                return response()->json(['mobile'=>$mobile,'expires_in'=>$remaining,'resend_in'=>max($mobileWait,$networkWait),'demo'=>$sender->demo(),'reused'=>true]);
            }
            if($networkWait>=$mobileWait&&$networkWait>0)return $this->retry('سقف ارسال پیامک روی این شبکه پر شده است.',$networkWait,'network');
            if($mobileWait>0)return $this->retry('برای این شماره به‌تازگی درخواست کد ثبت شده است.',$mobileWait,'mobile');

            RateLimiter::hit($ip,60);
            $u=User::where('mobile',$mobile)->where('active',true)->first();
            if(!$u){
                RateLimiter::hit($key,60);
                return response()->json(['message'=>'ارسال کد برای این شماره امکان‌پذیر نیست. با مدیریت تماس بگیرید.'],422);
            }
            try{$code=$sender->issue($mobile);}
            catch(\RuntimeException){
                RateLimiter::hit($key,15);
                return $this->retry('ارسال پیامک تأیید نشد.',15,'mobile',503);
            }
            $r->session()->put('hivad_otp',['user_id'=>$u->id,'mobile'=>$mobile,'hash'=>Hash::make($code),'expires_at'=>now()->timestamp+180,'attempts'=>0]);
            RateLimiter::hit($key,60);
            return response()->json(['mobile'=>$mobile,'expires_in'=>180,'resend_in'=>60,'demo'=>$sender->demo()]);
        }finally{$lock->release();}
    }
    public function verify(Request $r){
        $r->validate(['code'=>'required|string|max:12']);
        if($r->user())return response()->json(['message'=>'قبلاً وارد شده‌اید.'],409);
        $otp=$r->session()->get('hivad_otp');$code=IranianMobile::digits(trim($r->input('code')));
        $ip='otp-verify-ip:'.$r->ip();
        if(RateLimiter::tooManyAttempts($ip,30))return $this->retry('تعداد تلاش‌های ورود روی این شبکه بیش از حد مجاز است.',RateLimiter::availableIn($ip),'network');
        RateLimiter::hit($ip,300);
        if(!$otp||$otp['expires_at']<=now()->timestamp||$otp['attempts']>=5){$r->session()->forget('hivad_otp');return response()->json(['message'=>'کد منقضی شده است؛ کد جدید درخواست کنید.'],422);}
        $key='otp-verify-mobile:'.$otp['mobile'];
        if(RateLimiter::tooManyAttempts($key,10))return $this->retry('تعداد تلاش‌های تأیید کد برای این شماره بیش از حد مجاز است.',RateLimiter::availableIn($key),'mobile');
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
