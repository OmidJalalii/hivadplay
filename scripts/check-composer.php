<?php
// No network access. Compare installed metadata to the local lock, then check autoload/platform.
try {
    $root=dirname(__DIR__);
    $read=static fn($p)=>json_decode(file_get_contents($root.'/'.$p),true,512,JSON_THROW_ON_ERROR);
    $lock=$read('composer.lock');$installed=$read('vendor/composer/installed.json');
    $map=static function(array $packages):array{
        $out=[];
        foreach($packages as $p)$out[$p['name']]=[$p['version'],$p['source']['reference']??null,$p['dist']['reference']??null];
        ksort($out);return $out;
    };
    if($map(array_merge($lock['packages'],$lock['packages-dev']??[]))!==$map($installed['packages']??$installed))exit(1);
    require $root.'/vendor/autoload.php';
    exit(0);
} catch(Throwable $e){fwrite(STDERR,"Local Composer dependencies need repair: ".$e->getMessage().PHP_EOL);exit(1);}
