<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
class ConsultationCrm {
 public function deliver(string $mobile,string $interest):bool{
  $url=trim((string)config('hivad.consultation_webhook_url'));$p=parse_url($url);
  if(!$p||($p['scheme']??'')!=='https'||strtolower($p['host']??'')!=='crm.hivadit.com'||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['query'])||isset($p['fragment'])||!preg_match('~^/api/lead-capture/[A-Za-z0-9_-]{12,160}$~D',$p['path']??''))return false;
  $label=['explore'=>'آشنایی عمومی','learning'=>'آموزش','community'=>'عضویت و مشارکت'][$interest];
  try{return Http::asJson()->acceptJson()->connectTimeout(4)->timeout(9)->withoutRedirecting()->post($url,['name'=>'مخاطب هیواد پلی','phone'=>$mobile,'email'=>'','description'=>"درخواست مشاوره رایگان HIVAD PLAY\nموضوع: ".$label."\nرضایت پیگیری ثبت شده است.\nمنبع: لندینگ هیواد پلی",'page_url'=>rtrim(config('app.url'),'/').'/'])->successful();}
  catch(\Throwable){return false;}
 }
}
