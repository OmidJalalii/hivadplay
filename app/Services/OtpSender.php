<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
final class OtpSender {
    public function demo():bool{return app()->environment(['local','testing'])&&config('hivad.demo_mode')&&config('hivad.otp_driver')==='demo';}
    public function issue(string $mobile):string{
        if($this->demo())return '12345';
        $url=(string)config('hivad.sms_endpoint');$token=(string)config('hivad.sms_token');
        if(config('hivad.otp_driver')!=='webhook'||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||$token==='')throw new RuntimeException('SMS unavailable');
        $code=(string)random_int(10000,99999);
        try{
            if(!Http::acceptJson()->withToken($token)->timeout(8)->post($url,['mobile'=>$mobile,'code'=>$code])->successful())throw new RuntimeException('SMS unavailable');
        }catch(\Throwable){throw new RuntimeException('SMS unavailable');}
        return $code;
    }
}
