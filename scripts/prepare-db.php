<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db=config('database.connections.mysql');
$local=config('hivad.blank_workshop')?'hivadplay_v2_workshop':'hivadplay_v2_demo';
if (!app()->environment('local') || !config('hivad.demo_mode') || config('database.default')!=='mysql'
    || $db['database']!==$local || !in_array($db['host'],['127.0.0.1','localhost'],true)
    || !empty($db['url']) || !empty($db['unix_socket'])) {
    fwrite(STDERR,"Easy Run requires the configured isolated local demo database. Check .env; no data was changed.\n");
    exit(2);
}
$name=in_array('--test',$argv,true)?'hivadplay_v2_test':$local;
try {
    $pdo=new PDO('mysql:host='.$db['host'].';port='.$db['port'].';charset=utf8mb4',$db['username'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>4]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS '.$name.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database ready: ".$name.PHP_EOL;
} catch(PDOException $e) {
    fwrite(STDERR,"Cannot connect to MySQL or create the isolated database. Start MySQL and verify credentials in .env.\n");
    exit(3);
}
