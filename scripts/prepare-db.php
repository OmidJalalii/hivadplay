<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db=config('database.connections.mysql');
if (!app()->environment('local') || !config('hivad.demo_mode') || config('database.default')!=='mysql'
    || $db['database']!=='hivadplay_v2_demo' || !in_array($db['host'],['127.0.0.1','localhost'],true)
    || !empty($db['url']) || !empty($db['unix_socket'])) {
    fwrite(STDERR,"Easy Run requires the isolated local hivadplay_v2_demo database. Check .env; no data was changed.\n");
    exit(2);
}
$name=in_array('--test',$argv,true)?'hivadplay_v2_test':'hivadplay_v2_demo';
try {
    $pdo=new PDO('mysql:host='.$db['host'].';port='.$db['port'].';charset=utf8mb4',$db['username'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>4]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS '.$name.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database ready: ".$name.PHP_EOL;
} catch(PDOException $e) {
    fwrite(STDERR,"Cannot connect to MySQL or create the isolated database. Start MySQL and verify credentials in .env.\n");
    exit(3);
}
