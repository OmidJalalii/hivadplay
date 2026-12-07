<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('hivad:reset-demo',function(){
    $db=config('database.connections.mysql');
    if(!app()->environment('local')||!config('hivad.demo_mode')||config('database.default')!=='mysql'||$db['database']!=='hivadplay_v2_demo'||!in_array($db['host'],['127.0.0.1','localhost'],true)||!empty($db['url'])){$this->error('Reset is allowed only on local v2 demo database.');return 1;}
    if($this->ask('Type RESET to destroy demo data')!=='RESET')return 0;
    return $this->call('migrate:fresh',['--seed'=>true,'--force'=>true]);
});
