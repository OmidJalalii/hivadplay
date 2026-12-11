<?php
namespace App\Support;
final class IranianMobile {
    public static function digits(string $v):string{return strtr($v,array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩',-1,PREG_SPLIT_NO_EMPTY),str_split('01234567890123456789')));}
    public static function normalize(string $v):string{
        $v=preg_replace('/[\s\-()]+/u','',self::digits(trim($v)));
        if(str_starts_with($v,'+98'))return '0'.substr($v,3);
        if(str_starts_with($v,'0098'))return '0'.substr($v,4);
        if(strlen($v)===10&&str_starts_with($v,'9'))return '0'.$v;
        return $v;
    }
}
