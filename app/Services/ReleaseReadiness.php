<?php
namespace App\Services;
class ReleaseReadiness {
 public function checks():array{
  $url=(string)config('app.url');$sms=(string)config('hivad.sms_endpoint');
  $reverb=config('broadcasting.connections.reverb',[]);
  $broadcast=config('broadcasting.default');
  return [
   'production_environment'=>app()->environment('production'),
   'release_explicitly_enabled'=>config('hivad.release_enabled')===true,
   'demo_disabled'=>!config('hivad.demo_mode')&&config('hivad.otp_driver')!=='demo',
   'debug_disabled'=>!config('app.debug'),
   'app_key_configured'=>(string)config('app.key')!=='',
   'https_url'=>filter_var($url,FILTER_VALIDATE_URL)!==false&&parse_url($url,PHP_URL_SCHEME)==='https',
   'secure_cookie'=>config('session.secure')===true&&config('session.http_only')===true,
   'sms_configured'=>config('hivad.otp_driver')==='webhook'&&filter_var($sms,FILTER_VALIDATE_URL)!==false&&parse_url($sms,PHP_URL_SCHEME)==='https'&&(string)config('hivad.sms_token')!=='',
   'broadcast_configured'=>$broadcast==='null'||($broadcast==='reverb'&&($reverb['options']['scheme']??null)==='https'&&!empty($reverb['key'])&&!empty($reverb['app_id'])&&strlen((string)($reverb['secret']??''))>=32&&($reverb['secret']??null)!=='local-only-change-before-production')
  ];
 }
 public function enabled():bool{return !in_array(false,$this->checks(),true);}
}
